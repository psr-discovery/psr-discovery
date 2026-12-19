<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use PsrDiscovery\Http\Client;
use PsrDiscovery\Integration\Runtime\Checks;

return static function (Checks $checks, array $context): void {
    $client = new Client();
    $url = $context['url'];
    $seen = static function (ResponseInterface $response): array {
        $echo = json_decode((string) $response->getBody(), true);

        return [$response->getStatusCode(), $echo['method'] ?? null, $echo['path'] ?? null, $echo['query'] ?? null, $echo['headers']['content-type'] ?? null, $echo['headers']['x-check'] ?? null, $echo['body'] ?? null];
    };
    $same = static fn(array $expected, array $found): bool|string => $expected === $found ? true : 'the server saw ' . json_encode($found);

    $checks->attempt('the client sends a GET request', static fn(): bool|string => $same([200, 'GET', '/items', ['page' => '2'], null, 'get', ''], $seen($client->get("{$url}/items?page=2", ['X-Check' => 'get']))));
    $checks->attempt('the client posts JSON', static fn(): bool|string => $same([200, 'POST', '/items', [], 'application/json', null, '{"name":"widget"}'], $seen($client->post("{$url}/items", json: ['name' => 'widget']))));
    $checks->attempt('the client puts a body', static fn(): bool|string => $same([200, 'PUT', '/items/7', [], 'text/plain', null, 'widget'], $seen($client->put("{$url}/items/7", ['Content-Type' => 'text/plain'], 'widget'))));
    $checks->attempt('the client patches with JSON', static fn(): bool|string => $same([200, 'PATCH', '/items/7', [], 'application/json', null, '{"name":null}'], $seen($client->patch("{$url}/items/7", json: ['name' => null]))));
    $checks->attempt('the client sends a DELETE request', static fn(): bool|string => $same([200, 'DELETE', '/items/7', [], null, null, ''], $seen($client->delete("{$url}/items/7"))));
    $checks->attempt('the client sends an OPTIONS request', static fn(): bool|string => $same([200, 'OPTIONS', '/items', [], null, null, ''], $seen($client->options("{$url}/items"))));
    $checks->attempt('the client sends a HEAD request', static fn(): bool|string => $same([200, ''], [$client->head("{$url}/items")->getStatusCode(), (string) $client->head("{$url}/items")->getBody()]));
    $checks->attempt('the client sends a request built by its factories', static fn(): bool|string => $same([200, 'POST', '/upload', ['kind' => 'text'], 'text/plain', null, 'payload'], $seen($client->sendRequest($client->createRequest('POST', $client->createUri("{$url}/upload?kind=text"))->withHeader('Content-Type', 'text/plain')->withBody($client->createStream('payload'))))));
    $checks->attempt('the client builds the server request of this process', static function () use ($client, $same): bool|string {
        $request = $client->createServerRequestFromGlobals(['REQUEST_METHOD' => 'POST', 'HTTP_HOST' => 'example.test:8443', 'HTTPS' => 'on', 'REQUEST_URI' => '/form?step=2', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded'], ['step' => '2'], ['name' => 'widget']);

        return $same(['POST', 'https://example.test:8443/form?step=2', ['step' => '2'], ['name' => 'widget']], [$request->getMethod(), (string) $request->getUri(), $request->getQueryParams(), $request->getParsedBody()]);
    });
};
