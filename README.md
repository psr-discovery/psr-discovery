# PSR Discovery

**Resolve PSR implementations for libraries and SDKs: the application's own services first, a tested default second, and an error that says what to install last.**

This is the monorepo of PSR Discovery 2. Each directory in `packages/` is published to its own read-only repository.

## Packages

| Package | Contents | Status |
|---|---|---|
| [`psr-discovery/discovery`](packages/discovery) | The engine, the `Discover` facade, the registry of supported implementations and the framework bridges | 2.0 in development |
| [`psr-discovery/cakephp`](packages/cakephp) | The CakePHP 5 plugin: attaches the application's container, logger and cache | 2.0 in development |
| [`psr-discovery/drupal`](packages/drupal) | Drupal 10.6, 11 and 12: attaches the site's container and default logger channel, with no module to enable | 2.0 in development |
| `psr-discovery/composer-plugin` | Opt-in: compiles bindings and preferences at install time | planned |
| [`psr-discovery/http`](packages/http) | One PSR-18 client that is also the six PSR-17 factories: every call goes to what discovery finds, with verb methods, JSON bodies and server requests from PHP's globals | 2.0 in development |

Version 1 lives in the [ten original repositories](https://github.com/psr-discovery) on their `1.x` branches, and receives fixes and registry updates through 2027-12-31.

## Requirements

- PHP 8.5 or newer
- Composer 2

## Contributing

All development happens here. See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

Dual-licensed under [MIT](LICENSE-MIT) or [Apache-2.0](LICENSE-APACHE), at your option.
