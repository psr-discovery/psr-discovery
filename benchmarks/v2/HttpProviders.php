<?php

declare(strict_types=1);

namespace PsrDiscovery\Benchmarks;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use PsrDiscovery\Discovery;
use PsrDiscovery\Provider;

final class HttpProviders
{
    /**
     * @return list<Provider>
     */
    public static function all(): array
    {
        return [
            new Provider('psr-mock/http-client-implementation', '^1.0', [ClientInterface::class => static fn(): object => new \PsrMock\Psr18\Client()], testing: true),
            new Provider('php-http/mock-client', '^1.5', [ClientInterface::class => static fn(Discovery $d): object => new \Http\Mock\Client(responseFactory: $d->get(ResponseFactoryInterface::class))], testing: true),
            new Provider('guzzlehttp/guzzle', '^7.0 || ^8.0', [ClientInterface::class => static fn(): object => new \GuzzleHttp\Client()]),
            new Provider('symfony/http-client', '^4.3 || ^5.0 || ^6.0 || ^7.0 || ^8.0', [ClientInterface::class => static fn(Discovery $d): object => new \Symfony\Component\HttpClient\Psr18Client(responseFactory: $d->get(ResponseFactoryInterface::class), streamFactory: $d->get(StreamFactoryInterface::class))]),
            new Provider('php-http/guzzle7-adapter', '^0.1 || ^1.0', [ClientInterface::class => static fn(): object => new \Http\Adapter\Guzzle7\Client()]),
            new Provider('php-http/curl-client', '^2.1', [ClientInterface::class => static fn(Discovery $d): object => new \Http\Client\Curl\Client(responseFactory: $d->get(ResponseFactoryInterface::class), streamFactory: $d->get(StreamFactoryInterface::class))]),
            new Provider('kriswallsmith/buzz', '^1.0', [ClientInterface::class => static fn(Discovery $d): object => new \Buzz\Client\FileGetContents(responseFactory: $d->get(ResponseFactoryInterface::class))]),
            new Provider('php-http/socket-client', '^2.0', [ClientInterface::class => static fn(): object => new \Http\Client\Socket\Client()]),
            new Provider('voku/httpful', '^2.2 || ^3.0 || ^4.0', [ClientInterface::class => static fn(): object => new \Httpful\Client()]),
            new Provider('joomla/http', '^3.0 || ^4.0', [ClientInterface::class => static fn(): object => new \Joomla\Http\Http()]),
            new Provider('nimbly/shuttle', '^1.0 || ^2.0', [ClientInterface::class => static fn(Discovery $d): object => new \Nimbly\Shuttle\Shuttle(requestFactory: $d->get(RequestFactoryInterface::class), responseFactory: $d->get(ResponseFactoryInterface::class), streamFactory: $d->get(StreamFactoryInterface::class), uriFactory: $d->get(UriFactoryInterface::class))]),
            new Provider('art4/requests-psr18-adapter', '^1.0.1', [ClientInterface::class => static fn(): object => new \Art4\Requests\Psr\HttpClient()]),
            new Provider('cakephp/http', '^4.0 || ^5.0', [ClientInterface::class => static fn(): object => new \Cake\Http\Client()]),
        ];
    }
}
