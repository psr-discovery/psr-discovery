# psr-discovery/cakephp

The CakePHP plugin for [PSR Discovery](https://github.com/psr-discovery/discovery): libraries and SDKs that resolve PSR implementations through `psr-discovery/discovery` get the services, the logger and the cache of your CakePHP application.

> **Status:** 2.0 is in development.

## Installation

```bash
composer require psr-discovery/cakephp
bin/cake plugin load PsrDiscovery/CakePHP
```

It needs PHP 8.5 and CakePHP 5. `bin/cake plugin load` adds the plugin to `config/plugins.php`. An application that loads its plugins in `Application::bootstrap()` calls `$this->addPlugin('PsrDiscovery/CakePHP')` there instead. Composer installs `psr-discovery/discovery` with it.

## Quickstart

Once the plugin is loaded there is nothing to call. A library that asks discovery for a PSR implementation gets the application's:

```php
use PsrDiscovery\Discover;

Discover::logger();      // writes to the loggers configured under Log in config/app.php
Discover::simpleCache(); // the default cache configuration
Discover::container();   // the application's container
```

## Core concepts

### Where services come from

`CakePHPPlugin::bootstrap()` attaches the application's container to discovery through a `Host`. Each lookup asks the application for its container at that moment, so a container another plugin replaced through the `Application.buildContainer` event is the one that answers. CakePHP builds its container on first use; when a library asks discovery for something before the application has needed its container, that lookup builds it.

CakePHP's container has an entry for a PSR interface only when the application or a plugin registered one in `services()`, so discovery takes those from it and the plugin answers three more:

- **PSR-11:** the container itself.
- **PSR-3:** a `CakeLogger`, while at least one logger is configured. Its `log()` passes every message to `Log::write()`, so it reaches each logger configured for its level and scope, as `Log::warning()` would, and throws `Psr\Log\InvalidArgumentException` for a level PSR-3 does not define.
- **PSR-16:** `Cache::pool('default')`, while the `default` cache is configured and caching is enabled.

A service the application registers for one of these interfaces takes precedence. Everything else comes from discovery's built-in providers, which build an HTTP client from `cakephp/http` and a clock from `cakephp/chronos`.

### Explaining what the application gets

```bash
bin/cake psr-discovery explain
bin/cake psr-discovery explain logger -v
```

The command prints one line for each shortcut of `Discover`: the class your application gets and where it comes from, or why nothing is discovered and what to install. It is the report [`vendor/bin/psr-discovery explain`](https://github.com/psr-discovery/discovery#explaining-a-result) prints, from inside the booted application. A name narrows it to one shortcut or interface, `-v` adds what was tried and `--json` prints the lines as data.

`CakePHPPlugin::console()` adds `ExplainCommand` under the name `ExplainCommand::defaultName()` returns, and `ExplainCommand::getDescription()` is the line `bin/cake` lists it with. `ExplainCommand::execute()` returns 1 when a name was given and nothing is discovered for it, and 2 for a name that is not a shortcut, an interface or a class.

### Plugin hooks

Only the bootstrap and console hooks are enabled. The plugin adds no routes, middleware, services or event listeners.

## Next steps

- [`psr-discovery/discovery`](https://github.com/psr-discovery/discovery): how lookups work, `Discover::explain()` and testing with fakes
- [CHANGELOG](https://github.com/psr-discovery/psr-discovery/blob/2.x/CHANGELOG.md)
- [Contributing](https://github.com/psr-discovery/psr-discovery/blob/2.x/CONTRIBUTING.md)
