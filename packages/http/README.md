# psr-discovery/http

One HTTP client for libraries and SDKs. `PsrDiscovery\Http\Client` is a PSR-18 client and all six PSR-17 factories in one object, and every call goes to the client and the factories that [PSR Discovery](https://github.com/psr-discovery/discovery) finds: the application's own first, an installed package second.

> **Status:** 2.0 is in development.

## Installation

```bash
composer require psr-discovery/http
```

It needs PHP 8.5 or newer. Composer installs `psr-discovery/discovery`, `psr/http-client`, `psr/http-factory` and `psr/http-message` 2 with it. The package sends nothing by itself: the application, or your library's own `require`, brings a PSR-18 client and a PSR-7 implementation, such as `guzzlehttp/guzzle`.

## Quickstart

```php
use PsrDiscovery\Http\Client;

final class Orders
{
    public function __construct(
        private Client $http = new Client(),
    ) {}

    public function find(int $id): array
    {
        $response = $this->http->get("https://api.example.com/orders/{$id}", ['Accept' => 'application/json']);

        return json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function pay(int $id, int $amount): void
    {
        $this->http->post("https://api.example.com/orders/{$id}/payments", json: ['amount' => $amount]);
    }
}
```

Constructing the client looks nothing up. Each call asks discovery at that moment, so the library uses the container a framework attaches later, the client an application registers, or the fake a test sets.

## Core concepts

### One object, seven interfaces

`Client` can be passed wherever a library expects a PSR-18 client or a PSR-17 factory. Each method asks discovery for the interface it belongs to:

| Method | Interface |
|---|---|
| `sendRequest()` | `Psr\Http\Client\ClientInterface` |
| `createRequest()` | `Psr\Http\Message\RequestFactoryInterface` |
| `createResponse()` | `Psr\Http\Message\ResponseFactoryInterface` |
| `createServerRequest()` | `Psr\Http\Message\ServerRequestFactoryInterface` |
| `createStream()`, `createStreamFromFile()`, `createStreamFromResource()` | `Psr\Http\Message\StreamFactoryInterface` |
| `createUploadedFile()` | `Psr\Http\Message\UploadedFileFactoryInterface` |
| `createUri()` | `Psr\Http\Message\UriFactoryInterface` |

The factories may come from different places, such as the request factory from the application's container and the stream factory from an installed package. PSR-7 objects of different packages work together.

### Every call asks again

`new Client()` goes through the `Discover` facade on every call and keeps nothing, which is why it is safe to construct before the application has booted. A lookup is cheap: discovery shares what a provider built, and what the application's container returns is the container's to share.

A library that configures its own engine passes it, and the client asks that engine instead: `new Client($discovery)`.

### Sending requests

`request()` builds a request with the discovered factories and sends it. `get()`, `head()`, `options()`, `post()`, `put()`, `patch()` and `delete()` name the method for you.

```php
$http->get($uri, ['Accept' => ['application/json', 'text/plain']]);
$http->post($uri, ['Content-Type' => 'application/x-www-form-urlencoded'], 'name=Ada');
$http->put($uri, body: $stream);
$http->patch($uri, ['Content-Type' => 'application/merge-patch+json'], json: ['paid' => true]);
$http->delete($uri);
$http->request('PURGE', $uri);
```

- The URI is a string or a `UriInterface`. A header is a string, or a list of strings to send several values.
- `body` is a string or a `StreamInterface`. `request()`, `post()`, `put()`, `patch()` and `delete()` take one.
- `json` is any value `json_encode()` accepts. It becomes the body, with `Content-Type: application/json` unless the headers name a content type. `null` means no JSON.
- A response with a 4xx or 5xx status is returned, not thrown, as PSR-18 requires of the client behind it.

### Server requests from PHP's globals

`createServerRequestFromGlobals()` builds a PSR-7 server request from `$_SERVER`, `$_GET`, `$_POST`, `$_COOKIE`, `$_FILES` and `php://input`. `createUriFromGlobals()` builds only its URI. Both take arrays to use in place of the superglobals.

- The scheme comes from `HTTPS`, the host from the `Host` header, then `SERVER_NAME`, then `localhost`, and the port from the `Host` header, then `SERVER_PORT`. A `Host` header that is not a host name is ignored.
- `X-Forwarded-*` headers are not trusted. Behind a proxy, apply them yourself for the proxies you trust.
- The `Host` header is what the client claims. Check it against the hosts you serve before you build links from the URI.
- The parsed body is `$_POST` for a `POST` request with a form content type, as PSR-7 specifies, and `null` otherwise.
- Uploaded files become `UploadedFileInterface` objects, in the tree PSR-7 specifies for fields such as `documents[letters][]`. The files array is trusted as `$_FILES` is: every `tmp_name` of a successful upload is opened, so never fill it from request data.

### When the application registers this class

An application can register `Client` in its container as its own PSR-18 client or PSR-17 factory. Discovery then hands the client to itself, so a `Client` never calls another `Client`: when the container answers with one, it asks discovery again without the container and uses what an installed package provides.

## Testing

```php
use Psr\Http\Client\ClientInterface;
use PsrDiscovery\Discover;

Discover::fake(ClientInterface::class, $fake);

// ... the code under test sends through $fake, even with a Client it constructed earlier

Discover::reset();
```

With `Discover::testing()` on, discovery also picks an installed mock client, such as `php-http/mock-client`, by itself.

## Errors

- `PsrDiscovery\Exceptions\NotDiscovered` when no client or factory is found. Its message says which package to install. It is deliberately not a PSR-18 exception: code that retries on `ClientExceptionInterface` should not retry a missing package.
- What the discovered client throws, such as a PSR-18 `NetworkExceptionInterface`, passes through unchanged.
- `InvalidArgumentException` when a call gives both `body` and `json`, and `JsonException` when `json` cannot be encoded. Nothing is sent in either case.
- `LogicException` when a `Client` is bound as its own implementation with `Discover::fake()` or `Discovery::withBinding()`, since no other source is left to ask.

## Next steps

- [`psr-discovery/discovery`](https://github.com/psr-discovery/discovery): how lookups work, `Discover::explain()` and the supported packages
- [Coming from php-http/discovery](https://github.com/psr-discovery/discovery#coming-from-php-httpdiscovery): `Client` takes the place of `Http\Discovery\Psr18Client` and `Psr17Factory`
- [CHANGELOG](https://github.com/psr-discovery/psr-discovery/blob/2.x/CHANGELOG.md)
- [Contributing](https://github.com/psr-discovery/psr-discovery/blob/2.x/CONTRIBUTING.md)
