<?php

declare(strict_types=1);

namespace PsrDiscovery\Benchmarks;

use PhpBench\Attributes\BeforeMethods;
use Psr\Http\Client\ClientInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Discovery;
use PsrDiscovery\Provider;

#[BeforeMethods('setUp')]
final class ResolveBench
{
    private Discovery $warm;

    /** @var list<Provider> */
    private array $providers;

    public function setUp(): void
    {
        $this->providers = HttpProviders::all();
        $this->warm = new Discovery();
        $this->warm->get(ClientInterface::class);
        Discover::reset();
        Discover::httpClient();
    }

    public function benchFirstLookup(): void
    {
        new Discovery()->get(ClientInterface::class);
    }

    public function benchFirstLookupThroughRegisteredProviders(): void
    {
        new Discovery(...$this->providers)->get(ClientInterface::class);
    }

    public function benchRepeatedLookup(): void
    {
        $this->warm->get(ClientInterface::class);
    }

    public function benchRepeatedLookupThroughTheFacade(): void
    {
        Discover::httpClient();
    }

    public function benchFreshInstance(): void
    {
        $this->warm->make(ClientInterface::class);
    }
}
