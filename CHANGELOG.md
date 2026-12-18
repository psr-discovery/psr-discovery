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
- Built-in providers for PSR-18 clients and PSR-17 factories, ported from `http-client-implementations` and `http-factory-implementations`. They are compiled into one constant registry with version ranges parsed ahead of time, so a first lookup no longer parses a constraint. A builder that serves several interfaces, such as Guzzle's `HttpFactory`, builds one instance for all of them.
- `Outcome::NeedsConfiguration`: `explain()` and `NotDiscovered` name an installed package that only the application can configure, such as `tempest/http-client`.

### Changed

- PHP 8.5 is the minimum.
- The suite is one monorepo, dual-licensed under MIT and Apache-2.0.
- `psr-mock/http-client-implementation`, `php-http/mock-client` and `psr-mock/http-factory-implementation` are used only while testing is on.
- `get()` and the shortcuts throw when nothing is found; `find()` returns `null`. Built instances are shared by default; `make()` builds a new one.

### Removed

- The eight `*-implementations` packages and `psr-discovery/all`, whose registries move into `psr-discovery/discovery`.
- `art4/requests-psr18-adapter` as a PSR-17 stream factory. Its `createStreamFromFile()` and `createStreamFromResource()` throw, and version 1 wrapped it in a stream implementation of its own; it is still discovered as a client and a request factory.
- `singleton` parameters, the plural `Discover` methods and the per-registry `use()`, `prefer()`, `add()` and `set()`.
