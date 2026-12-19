<?php

declare(strict_types=1);

namespace PsrDiscovery\Benchmarks;

use PhpBench\Attributes\BeforeMethods;
use Psr\Http\Message\RequestFactoryInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Http\Client;

#[BeforeMethods('setUp')]
final class ClientBench
{
    private Client $client;

    private RequestFactoryInterface $factory;

    public function setUp(): void
    {
        Discover::reset();
        $this->client = new Client();
        $this->factory = Discover::httpRequestFactory();
        $this->client->createRequest('GET', 'https://example.com');
    }

    public function benchCreateRequestThroughTheClient(): void
    {
        $this->client->createRequest('GET', 'https://example.com');
    }

    public function benchCreateRequestWithTheFactoryItself(): void
    {
        $this->factory->createRequest('GET', 'https://example.com');
    }
}
