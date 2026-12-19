# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and every package in this repository shares one version number.

## [Unreleased]

### Added

- `Discovery`, an immutable engine that implements PSR-11. A lookup tries bindings, then the host application's container, then providers, and continues with the next source when a source resolves the interface it is answering for.
- `Provider`: a package, a version range and the interfaces it builds. Builders receive the engine.
- `Discover`, a facade over one engine per process, with typed shortcuts for every PSR interface, `attach()` for the host container, `fake()`, `testing()`, `prefer()`, `register()` and `reset()`.
- `explain()`, returning an `Explanation` of every `Attempt` and its `Outcome`.
- `NotDiscovered` and `InvalidBinding`, PSR-11 exceptions whose messages say what to install or fix.
- Testing providers, used only once testing is switched on with `Discover::testing()` or `PSR_DISCOVERY_TESTING=1`.
- Built-in providers for every PSR the suite covers, ported from the eight `*-implementations` packages: PSR-3, PSR-6, PSR-16, PSR-17, PSR-18 and PSR-20 are built, and the packages version 1 listed as needing configuration are kept as hints. They are compiled into one constant registry with version ranges parsed ahead of time, so a first lookup no longer parses a constraint. A builder that serves several interfaces, such as Guzzle's `HttpFactory`, builds one instance for all of them.
- `Host`, a PSR-11 adapter for attaching an application's container: it looks the container up on every call, answers interfaces the container does not bind (`with()`) and claims an interface only while a condition holds (`withCondition()`).
- A Symfony bridge: Symfony Flex 2.2 and later registers `PsrDiscoveryBundle` even when only a library required discovery. The bundle attaches the PSR services the application configured on kernel boot, gives the kernel's container as the PSR-11 container, and detaches them on shutdown. It works with Symfony 6.4, 7.4 and 8.
- A Tempest bridge for Tempest 3.10 and later: Tempest discovers `DiscoveryHandler`, which attaches the application's container once the kernel has booted. It also gives what Tempest's initializers build, Tempest's clock as a PSR-20 clock, and the pool behind the default cache while caching is enabled.
- A Yii 3 bridge: Yii's config plugin runs `DiscoveryBootstrap::attach()` in the web and console bootstrap groups, which attaches the application's container. It works with `yiisoft/config` 1.1 and later. It also adds `psr-discovery:explain` to the console of `yiisoft/yii-console` 2.3 and later.
- `psr-discovery/cakephp`, a CakePHP 5 plugin loaded with `bin/cake plugin load PsrDiscovery/CakePHP`. It attaches the application's container, gives the configured loggers as a PSR-3 logger and the default cache as the PSR-16 cache, and adds `psr-discovery explain` to the Cake console.
- `psr-discovery/drupal`, for Drupal 10.6, 11 and 12. Composer loads its bootstrap with the autoloader, so there is no module to enable. It attaches the site's container, and gives the default logger channel as the PSR-3 logger. It adds `psr-discovery:explain` to Drush 13.7.3 and later, and to the `dr` console of Drupal 11.4 and later.
- `psr-discovery/http`: `PsrDiscovery\Http\Client`, one object that is a PSR-18 client and the six PSR-17 factories. Every call asks discovery, so it can be constructed before the application has booted. It adds `request()` and a method for each verb, with a `json` argument, and `createServerRequestFromGlobals()` and `createUriFromGlobals()`.
- `Discover::detach()` and `Discovery::withoutContainer()`, which detach the host container, or only the given one while it is still attached.
- A Laravel bridge, registered by package discovery, that attaches the application's container. It follows Octane's per-request application and does not ask Laravel for a PSR-6 pool or a PSR-7 request it cannot build.
- `Outcome::NeedsConfiguration`: `explain()` and `NotDiscovered` name an installed package that only the application can configure, such as `tempest/http-client`.
- `NotDiscovered::$suggestion`: the error and the explain commands suggest the package that fits the application instead of always the first one. In a Symfony application that is `symfony/http-client`, `symfony/clock` and `nyholm/psr7`, beside Slim it is `slim/psr7`, and beside Mezzio or Stratigility `laminas/laminas-diactoros`. A package named with `prefer()` or a registered provider comes first.
- `vendor/bin/psr-discovery explain`, `php artisan psr-discovery:explain` in Laravel, `bin/console psr-discovery:explain` in Symfony, `./yii psr-discovery:explain` in Yii 3, `bin/cake psr-discovery explain` in CakePHP and `drush psr-discovery:explain` or `dr psr-discovery:explain` in Drupal: one line for each shortcut of `Discover`, with the class it returns and where that comes from, or why an installed package did not answer and what to install. A name narrows it to one shortcut or interface and makes the exit code 1 when nothing is discovered for it, `-v` adds what was tried and `--json` prints data.
- `vendor/bin/psr-discovery explain --bootstrap=<file>` boots the application with that file first and explains what it gets, and `extra.psr-discovery.bootstrap` in the application's `composer.json` names the file once. The command attaches nothing itself: it says so when the file leaves no container attached, and explains the `Discovery` a file returns. Without a bootstrap it names the console command of the framework it finds installed.
- `Report`, the report those commands print, for a console of your own: `Report::of()` takes an engine and an optional name, and `text()`, `json()` and `code()` give the lines, the data and the exit code.

### Changed

- PHP 8.5 is the minimum.
- The suite is one monorepo, dual-licensed under MIT and Apache-2.0.
- `psr-mock/http-client-implementation`, `php-http/mock-client`, `psr-mock/http-factory-implementation` and the test loggers `colinodell/psr-testlogger` and `fig/log-test` are used only while testing is on.
- `apix/log` is named as needing configuration instead of being built: a logger with nothing attached writes nowhere. Outside testing, `Discover::logger()` needs a binding or the host container.
- `Discover::container()` and `Discover::eventDispatcher()` come only from a binding or the host container. A new, empty container or a dispatcher with no listeners is never built; the packages version 1 built (`symfony/dependency-injection`, `php-di/php-di`, `symfony/event-dispatcher`, `league/event` and others) are named as needing configuration.
- `cache/array-adapter`, `cache/apcu-adapter` and `cache/void-adapter` build one pool for PSR-6 and PSR-16.
- `symfony/symfony`, `laravel/framework`, `cakephp/cakephp` and `tempest/framework` are no longer listed beside the components they replace. The component is discovered either way, and is now named once.
- `symfony/http-client` is discovered from 5.4.2 and 6.0.2. Earlier releases build a client whose destructor ends PHP 8.5 with a fatal error.
- `voku/httpful` is discovered up to version 4.
- The core requires `psr/container` `^1.1 || ^2.0`. Version 1.0 of the interfaces is no longer supported: the engine is a PSR-11 container that declares parameter types, which 1.0 does not allow.
- `get()` and the shortcuts throw when nothing is found; `find()` returns `null`. Built instances are shared by default; `make()` builds a new one.

### Removed

- The eight `*-implementations` packages and `psr-discovery/all`, whose registries move into `psr-discovery/discovery`.
- `art4/requests-psr18-adapter` as a PSR-17 stream factory. Its `createStreamFromFile()` and `createStreamFromResource()` throw, and version 1 wrapped it in a stream implementation of its own; it is still discovered as a client and a request factory.
- Releases that do not allow PHP 8.5, which version 2 requires: `cakephp/http` 4, `joomla/http` 3, `laminas/laminas-diactoros` 2, `lcobucci/clock` 2 and `symfony/http-client` 4 and 5.3. `orisai/clock` and `metasyntactical/inmemory-logger` have no such release and are no longer discovered.
- TYPO3 11, which reached end of life in October 2024.
- `singleton` parameters, the plural `Discover` methods and the per-registry `use()`, `prefer()`, `add()` and `set()`.
