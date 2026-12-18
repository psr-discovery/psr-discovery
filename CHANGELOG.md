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

### Changed

- PHP 8.5 is the minimum.
- The suite is one monorepo, dual-licensed under MIT and Apache-2.0.
- `get()` and the shortcuts throw when nothing is found; `find()` returns `null`. Built instances are shared by default; `make()` builds a new one.

### Removed

- The eight `*-implementations` packages and `psr-discovery/all`, whose registries move into `psr-discovery/discovery`.
- `singleton` parameters, the plural `Discover` methods and the per-registry `use()`, `prefer()`, `add()` and `set()`.
