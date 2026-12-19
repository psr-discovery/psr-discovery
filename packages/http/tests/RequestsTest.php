<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Uri;
use Psr\Http\Client\ClientInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Http\Client;
use PsrDiscovery\Http\Tests\Fixtures\RecordingClient;

beforeEach(function (): void {
    $this->recording = new RecordingClient(new Response(204));
    Discover::fake(ClientInterface::class, $this->recording);
});

afterEach(function (): void {
    Discover::reset();
});

it('builds a request from the method, the URI, the headers and the body, and sends it', function (): void {
    $response = new Client()->request('PATCH', 'https://example.com/orders/1', ['Accept' => 'application/json'], 'status=paid');

    $request = $this->recording->requests[0];

    expect($response)->toBe($this->recording->response)
        ->and($this->recording->requests)->toHaveCount(1)
        ->and($request->getMethod())->toBe('PATCH')
        ->and((string) $request->getUri())->toBe('https://example.com/orders/1')
        ->and($request->getHeaderLine('Accept'))->toBe('application/json')
        ->and((string) $request->getBody())->toBe('status=paid');
});

it('takes the URI as an object', function (): void {
    $uri = new Uri('https://example.com/orders');

    new Client()->request('GET', $uri);

    expect($this->recording->requests[0]->getUri())->toBe($uri);
});

it('sends every value of a header given as a list', function (): void {
    new Client()->request('GET', 'https://example.com', ['Accept' => ['text/html', 'application/json']]);

    expect($this->recording->requests[0]->getHeader('Accept'))->toBe(['text/html', 'application/json']);
});

it('uses a stream as the body as it is', function (): void {
    $stream = new HttpFactory()->createStream('abc');

    new Client()->request('POST', 'https://example.com', body: $stream);

    expect($this->recording->requests[0]->getBody())->toBe($stream);
});

it('sends no body and no content type when it is given neither', function (): void {
    new Client()->request('POST', 'https://example.com');

    expect((string) $this->recording->requests[0]->getBody())->toBe('')
        ->and($this->recording->requests[0]->hasHeader('Content-Type'))->toBeFalse();
});

it('encodes JSON as the body and names its type', function (): void {
    new Client()->request('POST', 'https://example.com', json: ['paid' => true]);

    expect((string) $this->recording->requests[0]->getBody())->toBe('{"paid":true}')
        ->and($this->recording->requests[0]->getHeaderLine('Content-Type'))->toBe('application/json');
});

it('encodes JSON that is empty or false', function (mixed $json, string $encoded): void {
    new Client()->request('POST', 'https://example.com', json: $json);

    expect((string) $this->recording->requests[0]->getBody())->toBe($encoded);
})->with([
    'an empty array' => [[], '[]'],
    'false' => [false, 'false'],
    'zero' => [0, '0'],
    'an empty string' => ['', '""'],
]);

it('keeps the content type the caller names for JSON', function (): void {
    new Client()->request('PATCH', 'https://example.com', ['content-type' => 'application/merge-patch+json'], json: ['paid' => true]);

    expect($this->recording->requests[0]->getHeaderLine('Content-Type'))->toBe('application/merge-patch+json');
});

it('throws on JSON that cannot be encoded and sends nothing', function (): void {
    expect(static fn(): mixed => new Client()->request('POST', 'https://example.com', json: NAN))->toThrow(JsonException::class)
        ->and($this->recording->requests)->toBe([]);
});

it('refuses a body together with JSON and sends nothing', function (): void {
    expect(static fn(): mixed => new Client()->request('POST', 'https://example.com', body: 'a=b', json: ['a' => 'b']))->toThrow(InvalidArgumentException::class)
        ->and($this->recording->requests)->toBe([]);
});

it('has a method for each verb that sends the URI and the headers', function (string $verb): void {
    $response = new Client()->{$verb}('https://example.com/orders', ['Accept' => 'application/json']);

    $request = $this->recording->requests[0];

    expect($response)->toBe($this->recording->response)
        ->and($request->getMethod())->toBe(strtoupper($verb))
        ->and((string) $request->getUri())->toBe('https://example.com/orders')
        ->and($request->getHeaderLine('Accept'))->toBe('application/json');
})->with(['get', 'head', 'options', 'post', 'put', 'patch', 'delete']);

it('sends a body with the verbs that take one', function (string $verb): void {
    new Client()->{$verb}('https://example.com/orders', body: 'status=paid');

    expect((string) $this->recording->requests[0]->getBody())->toBe('status=paid');
})->with(['post', 'put', 'patch', 'delete']);

it('sends JSON with the verbs that take a body', function (string $verb): void {
    new Client()->{$verb}('https://example.com/orders', json: ['paid' => true]);

    expect((string) $this->recording->requests[0]->getBody())->toBe('{"paid":true}')
        ->and($this->recording->requests[0]->getHeaderLine('Content-Type'))->toBe('application/json');
})->with(['post', 'put', 'patch', 'delete']);
