<?php

declare(strict_types=1);

namespace PsrDiscovery\Benchmarks\V1;

use Closure;
use PhpBench\Attributes\BeforeMethods;
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr18\Clients;

#[BeforeMethods('setUp')]
final class ResolveBench
{
    private Closure $forget;

    public function setUp(): void
    {
        $discover = Closure::bind(static function (): void {
            self::$candidates = [];
            self::$discovered = [];
            self::$extendedCandidates = [];
            self::$singletons = [];
            self::$snapshots = [];
        }, null, Discover::class);
        $clients = Closure::bind(static function (): void {
            self::$candidates = null;
            self::$extendedCandidates = null;
            self::$using = null;
        }, null, Clients::class);
        $this->forget = static function () use ($discover, $clients): void {
            $discover();
            $clients();
        };
        Discover::httpClient(singleton: true);
    }

    public function benchFirstLookup(): void
    {
        ($this->forget)();
        Discover::httpClient();
    }

    public function benchRepeatedLookup(): void
    {
        Discover::httpClient(singleton: true);
    }

    public function benchFreshInstance(): void
    {
        Discover::httpClient();
    }

    public function benchForgetOnly(): void
    {
        ($this->forget)();
    }
}
