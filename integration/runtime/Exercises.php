<?php

declare(strict_types=1);

namespace PsrDiscovery\Integration\Runtime;

use DateTimeImmutable;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use stdClass;

final class Exercises
{
    /**
     * @param array<string, object> $instances
     */
    public static function run(Checks $checks, string $method, object $instance, array $instances, string $url): void
    {
        match ($method) {
            'cache' => $checks->attempt('cache keeps an item', static fn(): bool|string => self::cache($instance)),
            'clock' => $checks->attempt('clock tells the time', static fn(): bool|string => self::clock($instance)),
            'container' => $checks->attempt('container reports a missing entry', static fn(): bool|string => self::container($instance)),
            'eventDispatcher' => $checks->attempt('eventDispatcher dispatches an event', static fn(): bool|string => self::eventDispatcher($instance)),
            'httpClient' => self::client($checks, $instance, $instances, $url),
            'httpRequestFactory' => $checks->attempt('httpRequestFactory creates a request', static fn(): bool|string => self::request($instance)),
            'httpResponseFactory' => $checks->attempt('httpResponseFactory creates a response', static fn(): bool|string => self::response($instance)),
            'httpServerRequestFactory' => $checks->attempt('httpServerRequestFactory creates a server request', static fn(): bool|string => self::serverRequest($instance)),
            'httpStreamFactory' => $checks->attempt('httpStreamFactory creates streams', static fn(): bool|string => self::streams($instance)),
            'httpUploadedFileFactory' => self::upload($checks, $instance, $instances),
            'httpUriFactory' => $checks->attempt('httpUriFactory creates a URI', static fn(): bool|string => self::uri($instance)),
            'logger' => $checks->attempt('logger writes a record', static fn(): bool => self::logger($instance)),
            'simpleCache' => $checks->attempt('simpleCache keeps a value', static fn(): bool|string => self::simpleCache($instance)),
            default => $checks->that("{$method} is exercised", false, 'no exercise knows this method'),
        };
    }

    private static function cache(CacheItemPoolInterface $cache): bool|string
    {
        $item = $cache->getItem('psr_discovery_integration');
        $item->set('value');

        if (!$cache->save($item)) {
            return 'save() returned false';
        }

        $stored = $cache->getItem('psr_discovery_integration');

        return $stored->isHit() && 'value' === $stored->get() ? true : 'the saved item did not come back';
    }

    /**
     * @param array<string, object> $instances
     */
    private static function client(Checks $checks, ClientInterface $client, array $instances, string $url): void
    {
        $requests = $instances['httpRequestFactory'] ?? null;
        $streams = $instances['httpStreamFactory'] ?? null;

        if (!$requests instanceof RequestFactoryInterface) {
            $checks->skip('httpClient sends a request', 'no request factory was discovered to build it with');

            return;
        }

        $checks->attempt('httpClient sends a request', static function () use ($client, $requests, $streams, $url): bool|string {
            $request = $streams instanceof StreamFactoryInterface
                ? $requests->createRequest('POST', $url . '/echo?source=psr-discovery')->withHeader('Content-Type', 'text/plain')->withBody($streams->createStream('ping'))
                : $requests->createRequest('GET', $url . '/echo?source=psr-discovery');

            $response = $client->sendRequest($request);
            $echo = json_decode((string) $response->getBody(), true);

            if (200 !== $response->getStatusCode()) {
                return 'the server answered ' . $response->getStatusCode();
            }

            $found = is_array($echo) ? [$echo['method'] ?? null, $echo['path'] ?? null, $echo['query']['source'] ?? null, $echo['body'] ?? null] : null;

            return [$request->getMethod(), '/echo', 'psr-discovery', $streams instanceof StreamFactoryInterface ? 'ping' : ''] === $found ? true : 'the server saw ' . json_encode($found);
        });
    }

    private static function clock(ClockInterface $clock): bool|string
    {
        $now = $clock->now();

        return abs($now->getTimestamp() - new DateTimeImmutable()->getTimestamp()) <= 60 ? true : 'now() returned ' . $now->format(DATE_ATOM);
    }

    private static function container(ContainerInterface $container): bool|string
    {
        if ($container->has('psr-discovery.integration.missing')) {
            return 'has() returned true for an entry nobody defined';
        }

        try {
            $container->get('psr-discovery.integration.missing');
        } catch (NotFoundExceptionInterface) {
            return true;
        }

        return 'get() did not throw a NotFoundExceptionInterface';
    }

    private static function eventDispatcher(EventDispatcherInterface $dispatcher): bool|string
    {
        $event = new stdClass();

        return $event === $dispatcher->dispatch($event) ? true : 'dispatch() did not return the event it was given';
    }

    private static function logger(LoggerInterface $logger): bool
    {
        ob_start();

        try {
            $logger->info('psr-discovery integration check {id}', ['id' => 1]);
        } finally {
            ob_end_clean();
        }

        return true;
    }

    private static function request(RequestFactoryInterface $factory): bool|string
    {
        $request = $factory->createRequest('GET', 'https://example.test/path?query=1');
        $found = $request->getMethod() . ' ' . $request->getUri();

        return 'GET https://example.test/path?query=1' === $found ? true : 'it created ' . $found;
    }

    private static function response(ResponseFactoryInterface $factory): bool|string
    {
        $status = $factory->createResponse(201)->getStatusCode();

        return 201 === $status ? true : 'it created a response with status ' . $status;
    }

    private static function serverRequest(ServerRequestFactoryInterface $factory): bool|string
    {
        $request = $factory->createServerRequest('POST', 'https://example.test/path?query=1', ['REMOTE_ADDR' => '192.0.2.1']);
        $found = [$request->getMethod(), (string) $request->getUri(), $request->getServerParams()['REMOTE_ADDR'] ?? null];

        return ['POST', 'https://example.test/path?query=1', '192.0.2.1'] === $found ? true : 'it created ' . json_encode($found);
    }

    private static function simpleCache(CacheInterface $cache): bool|string
    {
        if (!$cache->set('psr_discovery_integration', 'value')) {
            return 'set() returned false';
        }

        return $cache->has('psr_discovery_integration') && 'value' === $cache->get('psr_discovery_integration') ? true : 'the stored value did not come back';
    }

    private static function streams(StreamFactoryInterface $factory): bool|string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'psr');
        file_put_contents($file, 'from a file');
        $resource = fopen('php://temp', 'r+b');
        fwrite($resource, 'from a resource');
        rewind($resource);

        try {
            $found = [
                (string) $factory->createStream('from a string'),
                (string) $factory->createStreamFromFile($file),
                (string) $factory->createStreamFromResource($resource),
            ];
        } finally {
            unlink($file);
        }

        return ['from a string', 'from a file', 'from a resource'] === $found ? true : 'it created ' . json_encode($found);
    }

    /**
     * @param array<string, object> $instances
     */
    private static function upload(Checks $checks, UploadedFileFactoryInterface $factory, array $instances): void
    {
        $streams = $instances['httpStreamFactory'] ?? null;

        if (!$streams instanceof StreamFactoryInterface) {
            $checks->skip('httpUploadedFileFactory creates an uploaded file', 'no stream factory was discovered to build its stream with');

            return;
        }

        $checks->attempt('httpUploadedFileFactory creates an uploaded file', static function () use ($factory, $streams): bool|string {
            $upload = $factory->createUploadedFile($streams->createStream('upload'), 6, UPLOAD_ERR_OK, 'upload.txt', 'text/plain');
            $found = [$upload->getSize(), $upload->getClientFilename(), (string) $upload->getStream()];

            return [6, 'upload.txt', 'upload'] === $found ? true : 'it created ' . json_encode($found);
        });
    }

    private static function uri(UriFactoryInterface $factory): bool|string
    {
        $uri = $factory->createUri('https://example.test:8443/path?query=1#fragment');
        $found = [$uri->getScheme(), $uri->getHost(), $uri->getPort(), $uri->getPath(), $uri->getQuery(), $uri->getFragment()];

        return ['https', 'example.test', 8443, '/path', 'query=1', 'fragment'] === $found ? true : 'it created ' . json_encode($found);
    }
}
