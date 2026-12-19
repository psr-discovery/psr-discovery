# Contributing

Everything is developed here, in the monorepo. Each directory in `packages/` is published to its own read-only repository, where pull requests are closed automatically with a pointer back here.

## Getting set up

```bash
mise trust && mise install
composer install
composer check
```

`mise.toml` pins PHP 8.5, the oldest version the suite supports. `composer check` runs everything CI runs except the benchmarks: the monorepo validator, PHPStan, Psalm, Rector, php-cs-fixer and the tests. `composer test:coverage` needs pcov or Xdebug and requires 100% line coverage.

## Benchmarks

`composer bench` runs the phpbench suite in `benchmarks/v2`. `composer bench:v1` installs version 1 into `benchmarks/v1` and runs the same subjects against it, so the two can be compared on one machine. CI reports both and gates on neither.

## Adding or changing a provider

Built-in providers live in `packages/discovery/src/Internal/Providers`, one class per PSR. Each builder is a public static method with a `#[Builds]` attribute naming the interfaces it builds, the package and its version range, and `testing: true` for fakes and mocks. Its native return type must be exactly those interfaces (an intersection when there are several), and it may take the `Discovery` engine to resolve what it needs. Declaration order is priority. A package that is recognised but only the application can configure gets a `#[Hint]` on the class. Name the component, not the framework that replaces it: `symfony/clock` is found in an application that requires `symfony/symfony`, because Composer reports a replaced package as installed. When a framework's documentation asks for a package it does not require itself, name the framework in `with:` (`with: ['slim/slim']` on the builders of `slim/psr7`): the error then suggests that package in an application that has the framework, instead of the first package of the list. Add a cell for it to `integration/scenarios/suggestions.php`.

After any change, run `composer registry`. It checks every builder and writes `packages/discovery/src/Internal/Registry.php`, the constant registry the engine reads; the tests fail while that file is out of date. Version ranges must be numeric (`^1.0 || ^2.0`), not branches, so they can be compiled into bounds.

The monorepo cannot install every implementation at once, so PHPStan and Psalm do not report unknown classes or return types in the provider classes, and coverage leaves them out. The install matrix proves the builders instead. For every package and every term of its range, `composer matrix` installs the lowest and the highest release into a throwaway project beside the local `packages/discovery`, together with the PSR package of each interface, and calls the builders there. A cell fails when a builder throws or returns something other than its interfaces. A term that Composer cannot install on PHP 8.5, including one whose releases do not allow PHP 8.5, is reported as unresolvable and should be removed from the range: a builder covers only releases that an application on PHP 8.5 can install without ignoring platform requirements. Cells install releases that security advisories cover, since applications still run them.

Run the cells of one builder with `composer matrix -- --only='PsrDiscovery\Internal\Providers\Psr18::guzzle'`, list cells with `--list`, and check what a branch changed with `--changed=2.x`. Pull requests run the cells of the builders they add or change, and a nightly workflow runs every cell in ten shards.

## Integration tests

`composer integrate` installs the packages of this repository into small applications and checks what they discover there. Each file in `integration/scenarios` describes one application: the packages it requires, a bootstrap from `integration/apps` when the framework has to be booted, and what every `Discover` method is expected to return, written as `'<class> from <package>'` or `'<class> from the container'`. A method that is left out is expected to find nothing, and a `*` stands for any characters where a class name is generated. A scenario with `versions` makes one cell for each of them, such as `laravel-12` and `laravel-13`.

A cell fails when Composer cannot install it, when a method returns something other than the scenario expects, when a discovered object does not work (the HTTP client sends a request to a local server, a cache stores a value, a factory builds its message, the logger takes a record), when `vendor/bin/psr-discovery explain`, with or without the bootstrap of the cell, or the framework's `psr-discovery:explain` names something else than `Discover` returns, or when code in `packages/` raises a deprecation or a warning.

Run some cells with `composer integrate -- --only=laravel,symfony-8` and list them with `--list`. `--work=build/integration` keeps the installed projects, to look inside one. When a change is meant to alter what an application gets, run the cell with `--record`, which prints the new expectations, and copy them into the scenario in the same pull request.

Pull requests run every cell on PHP 8.5 in four shards. A weekly workflow runs them on PHP 8.5 and 8.6, which is where a new release of a framework shows up.

## Following releases

`composer releases` asks Packagist for the newest stable release of every package the registry builds or names as a hint, of the framework of every integration scenario (the first package each of its versions requires) and of every package a manifest in `packages/` requires. It reports a release that no range or cell allows, a package Packagist no longer has and a package marked as abandoned, and exits with 1 when it reports something. `composer releases -- --list` prints the ranges it follows and asks nothing.

A weekly workflow runs it, so a new major of a framework or of an implementation shows up as a failed run. Widen the range once `composer matrix` passes for the new term, add a version to the scenario, or remove a package that was abandoned. A range that is narrow on purpose is named in `Outdated::ACCEPTED` as `'<owner>: <package>'`, with the owner as the report prints it, and an abandoned package that stays in `Outdated::ABANDONED`. An entry in either list that is no longer needed is reported too.

## Rules the validator enforces

`composer monorepo:validate` fails when a package breaks the packaging rules: its name, the dual licence and identical licence files, the PHP 8.5 floor, runtime dependencies limited to `php`, `ext-*`, `psr/*`, sibling packages, `composer-runtime-api`, `composer-plugin-api` and `composer/semver`, one PSR-4 namespace under `PsrDiscovery\\`, no `extra.branch-alias` (packages take their version from the `N.x` branch), sibling constraints on the current major, and registration in the root `composer.json` and `phpunit.xml.dist`. It also checks that each package README has the sections Installation, Quickstart, Core concepts, Testing, Errors and Next steps, in that order, and names every public class, method, constant and property outside `Internal` namespaces.

## Branches and releases

Branches are named after the major they hold: `2.x` is the default, and the next major gets `3.x`. All packages release together with one version number. A release is a commit that moves the `Unreleased` section of `CHANGELOG.md` under the new version, and a tag with no `v` prefix. CI runs every check on the tag and, once they pass, pushes it to every published package repository.
