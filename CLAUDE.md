# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repository is

The PSR Discovery 2 monorepo (`github.com/psr-discovery/psr-discovery`). Like every repository of the suite, it names branches after the major they hold: the default branch is `2.x`, and a future major gets `3.x` beside it. After every check passes on a push to a `N.x` branch or a tag, CI splits each package into its read-only repository on the branch of the same name; `packages/discovery` goes to the `2.x` branch of `github.com/psr-discovery/discovery`, whose `1.x` branch still holds version 1. Version 1's other nine repositories live beside this one in the parent directory and are maintained there until 2027-12-31.

The layout and tooling follow the sister monorepo `psr-components`: one shared version, dual MIT and Apache-2.0 licence, `tools/bin/monorepo validate`, Pest 5, PHPStan max with strict rules, Psalm level 1, Rector and php-cs-fixer on PHP 8.5.

## Commands

Run everything from the repository root with PHP 8.5 (`mise trust && mise install` once per checkout; `mise exec -- <command>` if your shell does not activate mise).

- `composer check` - validator, linters and tests
- `composer test` - Pest, failing on risky tests, warnings and deprecations
- `composer test:coverage` - Pest with coverage, requires 100% (needs pcov)
- `composer lint` / `composer lint:fix` - PHPStan, Psalm, Rector, php-cs-fixer
- `composer monorepo:validate` - packaging rules and README completeness
- `composer matrix` - the install matrix: builds each provider at the lowest and highest release of every range term in a throwaway project (`--only=Class::method,...`, `--changed=<ref>`, `--shard=i/n`, `--list`, `--report=<file>`)
- `composer registry` - regenerate `packages/discovery/src/Internal/Registry.php` from the provider classes (a test fails while it is stale)
- `composer bench` / `composer bench:v1` - phpbench for version 2 (`benchmarks/v2`) and for version 1 installed apart in `benchmarks/v1`
- Single test: `vendor/bin/pest packages/discovery/tests/DiscoveryTest.php --filter="name"`

## Architecture of `packages/discovery`

- `Discovery` is the engine: a `final readonly` PSR-11 container holding an `Internal\Configuration` (providers, host container, bindings, preferences, testing) and an `Internal\State` (shared instances, the source each interface is being resolved from, cached provider order and eligibility, recorded failures). Every `with` method clones it with a changed configuration and a fresh `State`. PHPStan does not follow PHP 8.5's clone with properties, which is why configuration lives in a value object built from promoted constructor parameters.
- A lookup tries sources in order: bindings (level 0), the host container (1), providers (2). `State::$active` records the level an interface is being resolved at; a nested lookup of the same interface starts at the next level. That one rule prevents the Tempest loop (host factory calling discovery), lets a binding decorate what providers build, and turns a builder that asks for its own interface into a recorded failure.
- What the host container returns is never memoized. Provider results and binding-closure results are memoized for `get()`, not for `make()`.
- Candidates for an interface are the registered `Provider`s, then the built-in registry. Both become `Internal\Candidate`s, ordered testing first (only when testing is on), then by preference, then by position. A registry candidate is eligible when the installed normalized version falls inside its precomputed bounds (`version_compare`); dev branches, replaced packages and registered providers fall back to `composer/semver`. Get-memoization is also kept per builder (`State::$built`), so one builder serving several interfaces yields one instance.
- Built-in providers: `Internal\Providers\Psr{N}` classes whose static methods carry `#[Internal\Builds]` (interfaces, package, constraint, testing); `#[Internal\Hint]` on the class lists packages that need app configuration (`Outcome::NeedsConfiguration`). `tools/bin/registry` (`tools/src/Registry`) validates them by reflection (public static, return type exactly the interfaces, at most one `Discovery` parameter, numeric ranges) and renders `Internal\Registry` (`BUILDS`, `HINTS` constant arrays, kept in OPcache's immutable memory). Rector skips that file. The provider classes are excluded from coverage and from PHPStan `class.notFound`/`return.type` and Psalm `UndefinedClass`/`InvalidReturn*`/`MixedReturnStatement`, because the root cannot install every implementation; the install matrix proves the builders. `tools/src/Matrix` turns `Registry::BUILDS` into cells (one package, one range term, lowest or highest; builders sharing a package and term share a cell), `Runner` writes a manifest requiring the term, the PSR package of each interface, `nyholm/psr7` when a builder takes the engine, and the local `packages/discovery` as a path repository at `2.x-dev`, with advisory blocking off. It never ignores platform requirements, and `tools/matrix/probe.php` runs inside the cell's autoloader. Only `failed` fails the run; `unresolvable` (prune the term, unless the package is waiting on version 2 like `tempest/framework`) is reported. CI runs the changed builders on pull requests (`--changed` against the base commit, job `Install matrix (changed providers)`, which `Required` waits for); `.github/workflows/matrix.yml` runs everything nightly in ten shards on PHP 8.5 with APCu. Psalm reads native types only, so code that touches the raw registry arrays or builder results routes them through `mixed` parameters (`Discovery::provide()`, `host()`). Failures and wrong types are recorded, never swallowed silently, and feed `explain()` and `NotDiscovered`.
- `Host` (public) is the PSR-11 adapter every bridge attaches: it looks the container up through a closure on each call (Octane clones the app per request, Drupal rebuilds its container), answers ids the container does not bind (`with()`), and claims an id only while a condition holds (`withCondition()`), because frameworks' `has()` cannot be trusted (Laravel's PSR-6 alias exists without `symfony/cache`, Symfony's PSR ids are private, Tempest misses initializer-built services). The engine still lets what the host throws propagate, so a bridge claims only what it can deliver.
- Bridges with an automatic hook live in `src/Bridge/<Framework>` of the core package so an app gets them even when only a library required discovery: Laravel through `extra.laravel.providers` (`Bridge\Laravel\DiscoveryServiceProvider`, attaches `Container::getInstance()` on register). Symfony (core package type `symfony-bundle`, so Flex registers the bundle) and Tempest (`extra.tempest.can-discover`) follow; Drupal, CakePHP and Nette get separate packages because they need a user step anyway. A bridge exposes framework services the container does not bind only when the app configured them. Bridge tests boot the real framework (Testbench for Laravel). Laravel 12 cannot be installed next to Pest 5 (`symfony/process` ^7 against ^8.2), so the root dev set runs Laravel 13 and the CI job `Laravel N bridge` swaps in Testbench 10 and Pest 4 to run the bridge tests on Laravel 12, both majors at lowest and highest; Laravel's global helpers (`fake()`, `app()`, ...) are loaded in every test run, so test files must not declare functions with those names.
- `Discover` is the static facade over one engine. The default engine reads `PSR_DISCOVERY_TESTING` from `$_SERVER`, `$_ENV` or `getenv()`.
- Tests fake installed packages with `tests/Fixtures/Packages`, which calls `InstalledVersions::reload()` with extra package entries and restores the original data after each test.

## Provider rules carried over from version 1

- PSR-11 and PSR-14 are never built, only hinted: a fresh container or a dispatcher without listeners is never what a library wants. The same holds for loggers: only test loggers are built (testing-only); `apix/log`, which writes nowhere until configured, is a hint.
- Fakes, mocks and test loggers are `testing: true`. The unpublished `psr-mock/*` packages for cache, clock, container, event dispatcher, log and simple cache have no builder until they are released.
- PSR-6/PSR-16: `cache/array-adapter`, `cache/apcu-adapter` and `cache/void-adapter` are one builder each for both interfaces (one pool). No builder wraps a PSR-6 pool to answer for PSR-16; libraries with several backends and wrappers are hints. `cache/apcu-adapter` throws unless `extension_loaded('apcu')`.
- PSR-20: only a clock that tells the current time is built, each as its package ships it (timezones differ). Order is `nesbot/carbon` first (Carbon 3 requires `symfony/clock`), then `symfony/clock`, `lcobucci/clock`, `beste/clock`, then by installs; a clock added later goes last. Carbon is built as `FactoryImmutable` and Symfony as `Clock`, which follow test time.
- Laravel majors that reached end-of-life are dropped from ranges; abandoned packages are removed.
- Ranges cover only releases that install on PHP 8.5 without `--ignore-platform-req` and pass the matrix. A package with no such release has no builder (`orisai/clock`, `metasyntactical/inmemory-logger`); a range starts at the first release that works (`symfony/http-client` `^5.4.2 || ^6.0.2`, since earlier releases end PHP 8.5 with a fatal error).

## Rules every package follows

- PHP `^8.5`; runtime `require` only `php`, `ext-*`, `psr/*`, sibling `psr-discovery/*`, `composer-runtime-api`, `composer-plugin-api` and `composer/semver`.
- One PSR-4 root per package under `PsrDiscovery\\`. Packages take their version from the branch (`2.x-dev`), so no manifest declares `extra.branch-alias`; siblings require each other as `^2.0`. The validator's `$major` holds the current major.
- README sections in order: Installation, Quickstart, Core concepts, Testing, Errors, Next steps; the README names every public symbol outside `Internal`.
- `declare(strict_types=1)`, `final` classes, `#[Override]` on implemented methods, native types everywhere public, `#[NoDiscard]` on `with` methods. No code comments; PHPDoc only for types native syntax cannot express.
- Branches are named after their major (`2.x`); tags have no `v` prefix; all packages release together. CI sets `COMPOSER_ROOT_VERSION=2.x-dev`.
