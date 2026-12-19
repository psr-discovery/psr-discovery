<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\Stream;
use GuzzleHttp\Psr7\UploadedFile;
use GuzzleHttp\Psr7\Uri;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Discovery;
use PsrDiscovery\Exceptions\NotDiscovered;
use PsrDiscovery\Explanation;
use PsrDiscovery\Http\Client;
use PsrDiscovery\Http\Tests\Fixtures\Container;
use PsrDiscovery\Http\Tests\Fixtures\RecordingClient;
use PsrDiscovery\Provider;

afterEach(function (): void {
    Discover::reset();
});

dataset('factory methods', [
    'createRequest' => [RequestFactoryInterface::class, static fn(Client $client): object => $client->createRequest('GET', 'https://example.com'), Request::class],
    'createResponse' => [ResponseFactoryInterface::class, static fn(Client $client): object => $client->createResponse(), Response::class],
    'createServerRequest' => [ServerRequestFactoryInterface::class, static fn(Client $client): object => $client->createServerRequest('GET', 'https://example.com'), ServerRequest::class],
    'createStream' => [StreamFactoryInterface::class, static fn(Client $client): object => $client->createStream(), Stream::class],
    'createStreamFromFile' => [StreamFactoryInterface::class, static fn(Client $client): object => $client->createStreamFromFile(__FILE__), Stream::class],
    'createStreamFromResource' => [StreamFactoryInterface::class, static fn(Client $client): object => $client->createStreamFromResource(fopen('php://memory', 'r')), Stream::class],
    'createUploadedFile' => [UploadedFileFactoryInterface::class, static fn(Client $client): object => $client->createUploadedFile(new HttpFactory()->createStream('abc')), UploadedFile::class],
    'createUri' => [UriFactoryInterface::class, static fn(Client $client): object => $client->createUri(), Uri::class],
]);

it('sends a request through the client discovery finds', function (): void {
    $recording = new RecordingClient(new Response(204));
    Discover::fake(ClientInterface::class, $recording);
    $request = new Request('GET', 'https://example.com');

    $response = new Client()->sendRequest($request);

    expect($response)->toBe($recording->response)
        ->and($recording->requests)->toBe([$request]);
});

it('asks discovery again on every call', function (): void {
    $first = new RecordingClient(new Response(200));
    $second = new RecordingClient(new Response(201));
    $client = new Client();
    $request = new Request('GET', 'https://example.com');

    Discover::fake(ClientInterface::class, $first);
    $client->sendRequest($request);
    Discover::fake(ClientInterface::class, $second);
    $response = $client->sendRequest($request);

    expect($response)->toBe($second->response)
        ->and($first->requests)->toHaveCount(1)
        ->and($second->requests)->toHaveCount(1);
});

it('asks the engine it was given and not the facade', function (): void {
    $facade = new RecordingClient(new Response(200));
    $own = new RecordingClient(new Response(201));
    Discover::fake(ClientInterface::class, $facade);

    $response = new Client(new Discovery()->withBinding(ClientInterface::class, $own))->sendRequest(new Request('GET', 'https://example.com'));

    expect($response)->toBe($own->response)
        ->and($facade->requests)->toBe([]);
});

it('lets what discovery throws through, not as a PSR-18 exception', function (): void {
    $failure = new NotDiscovered(new Explanation(ClientInterface::class, []), ['guzzlehttp/guzzle']);
    $discovery = new Discovery()->withBinding(ClientInterface::class, static fn(): never => throw $failure);
    $thrown = null;

    try {
        new Client($discovery)->sendRequest(new Request('GET', 'https://example.com'));
    } catch (Throwable $error) {
        $thrown = $error;
    }

    expect($thrown)->toBe($failure)
        ->and($thrown)->not->toBeInstanceOf(ClientExceptionInterface::class);
});

it('asks discovery for the factory each method belongs to', function (string $interface, Closure $create, string $class): void {
    $factory = static fn(): HttpFactory => new HttpFactory();
    $container = new Container([
        RequestFactoryInterface::class => $factory,
        ResponseFactoryInterface::class => $factory,
        ServerRequestFactoryInterface::class => $factory,
        StreamFactoryInterface::class => $factory,
        UploadedFileFactoryInterface::class => $factory,
        UriFactoryInterface::class => $factory,
    ]);

    $created = $create(new Client(new Discovery()->withContainer($container)));

    expect($created)->toBeInstanceOf($class)
        ->and($container->asked)->toBe([$interface]);
})->with('factory methods');

it('creates a request with the method and the URI', function (): void {
    $request = new Client()->createRequest('POST', 'https://example.com/orders');

    expect($request->getMethod())->toBe('POST')
        ->and((string) $request->getUri())->toBe('https://example.com/orders');
});

it('creates a request from a URI object', function (): void {
    $uri = new Uri('https://example.com/orders');

    expect(new Client()->createRequest('GET', $uri)->getUri())->toBe($uri);
});

it('creates a response with the status code and the reason phrase', function (): void {
    $response = new Client()->createResponse(404, 'Nothing here');

    expect($response->getStatusCode())->toBe(404)
        ->and($response->getReasonPhrase())->toBe('Nothing here');
});

it('creates a response that is 200 by default', function (): void {
    expect(new Client()->createResponse()->getStatusCode())->toBe(200);
});

it('creates a server request with the method, the URI and the server parameters', function (): void {
    $request = new Client()->createServerRequest('PUT', 'https://example.com/orders/1', ['REMOTE_ADDR' => '192.0.2.1']);

    expect($request->getMethod())->toBe('PUT')
        ->and((string) $request->getUri())->toBe('https://example.com/orders/1')
        ->and($request->getServerParams())->toBe(['REMOTE_ADDR' => '192.0.2.1']);
});

it('creates a stream with the content', function (): void {
    expect((string) new Client()->createStream('abc'))->toBe('abc');
});

it('creates a stream from a file in the mode asked for', function (): void {
    $path = (string) tempnam(sys_get_temp_dir(), 'psr');
    file_put_contents($path, 'abc');
    $client = new Client();

    try {
        expect((string) $client->createStreamFromFile($path))->toBe('abc')
            ->and($client->createStreamFromFile($path)->isWritable())->toBeFalse()
            ->and($client->createStreamFromFile($path, 'r+')->isWritable())->toBeTrue();
    } finally {
        unlink($path);
    }
});

it('creates a stream from a resource', function (): void {
    $resource = fopen('php://memory', 'r+');
    fwrite($resource, 'abc');

    expect((string) new Client()->createStreamFromResource($resource))->toBe('abc');
});

it('creates an uploaded file with everything it was given', function (): void {
    $stream = new HttpFactory()->createStream('abc');

    $file = new Client()->createUploadedFile($stream, 3, UPLOAD_ERR_PARTIAL, 'notes.txt', 'text/plain');

    expect($file->getSize())->toBe(3)
        ->and($file->getError())->toBe(UPLOAD_ERR_PARTIAL)
        ->and($file->getClientFilename())->toBe('notes.txt')
        ->and($file->getClientMediaType())->toBe('text/plain');
});

it('creates an uploaded file that holds the stream', function (): void {
    $stream = new HttpFactory()->createStream('abc');

    expect(new Client()->createUploadedFile($stream)->getStream())->toBe($stream);
});

it('creates a URI', function (): void {
    expect((string) new Client()->createUri('https://example.com/orders?page=2'))->toBe('https://example.com/orders?page=2');
});

it('skips itself when the container gives it as a factory', function (string $interface, Closure $create, string $class): void {
    $discovery = null;
    $itself = static function () use (&$discovery): Client {
        return new Client($discovery);
    };
    $discovery = new Discovery()->withContainer(new Container([
        RequestFactoryInterface::class => $itself,
        ResponseFactoryInterface::class => $itself,
        ServerRequestFactoryInterface::class => $itself,
        StreamFactoryInterface::class => $itself,
        UploadedFileFactoryInterface::class => $itself,
        UriFactoryInterface::class => $itself,
    ]));

    expect($create(new Client($discovery)))->toBeInstanceOf($class);
})->with('factory methods');

it('skips itself when the container gives it as the client, and keeps what it found instead', function (): void {
    $recording = new RecordingClient(new Response(204));
    $builds = 0;
    $provider = new Provider('psr/http-client', '*', [ClientInterface::class => static function () use (&$builds, $recording): RecordingClient {
        ++$builds;

        return $recording;
    }]);
    $discovery = null;
    $discovery = new Discovery($provider)->withContainer(new Container([ClientInterface::class => static function () use (&$discovery): Client {
        return new Client($discovery);
    }]));
    $client = new Client($discovery);
    $request = new Request('GET', 'https://example.com');

    $client->sendRequest($request);
    $response = $client->sendRequest($request);

    expect($response)->toBe($recording->response)
        ->and($recording->requests)->toHaveCount(2)
        ->and($builds)->toBe(1);
});

it('refuses to call itself when it is bound as the client', function (): void {
    $discovery = new Discovery()->withBinding(ClientInterface::class, static fn(Discovery $discovery): Client => new Client($discovery));

    expect(static fn(): mixed => new Client($discovery)->sendRequest(new Request('GET', 'https://example.com')))
        ->toThrow(LogicException::class, ClientInterface::class);
});
