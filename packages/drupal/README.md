# psr-discovery/drupal

[PSR Discovery](https://github.com/psr-discovery/discovery) for Drupal: libraries and SDKs that resolve PSR implementations through `psr-discovery/discovery` get the logger, the HTTP client, the event dispatcher and the other services of your Drupal site.

> **Status:** 2.0 is in development.

## Installation

```bash
composer require psr-discovery/drupal
```

It needs PHP 8.5 and Drupal 10.6, 11 or 12. There is no module to enable: Composer loads the package's `bootstrap.php` with the autoloader, and Composer installs `psr-discovery/discovery` with it.

## Quickstart

There is nothing to call. A library that asks discovery for a PSR implementation gets the site's:

```php
use PsrDiscovery\Discover;

Discover::logger();          // the logger.channel.default service
Discover::httpClient();      // the http_client service
Discover::eventDispatcher(); // the event_dispatcher service
Discover::container();       // the site's container
```

## Core concepts

### Where services come from

`bootstrap.php` calls `Bootstrap::attach()`, which attaches the container behind `\Drupal::getContainer()` to discovery through a `Host`. Each lookup asks Drupal for the container it holds at that moment, so a container Drupal rebuilt, after a module was installed or a cache rebuild, is the one that answers.

Drupal registers its HTTP client and its event dispatcher under their PSR interfaces, and discovery takes whatever else the site or a module registers under one. The package answers two more:

- **PSR-3:** the `logger.channel.default` service, so messages reach every logger the site has, such as the database log or syslog.
- **PSR-11:** the container itself.

A service the site registers for one of these two interfaces takes precedence. Everything else, such as PSR-17 factories, comes from discovery's built-in providers.

### Before Drupal has a container

Composer loads `bootstrap.php` in every process that loads the autoloader, including ones that never start Drupal. Until Drupal has a container, the package answers for nothing, and discovery uses its providers.

## Next steps

- [`psr-discovery/discovery`](https://github.com/psr-discovery/discovery): how lookups work, `Discover::explain()` and testing with fakes
- [CHANGELOG](https://github.com/psr-discovery/psr-discovery/blob/2.x/CHANGELOG.md)
- [Contributing](https://github.com/psr-discovery/psr-discovery/blob/2.x/CONTRIBUTING.md)
