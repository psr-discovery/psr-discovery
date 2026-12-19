<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Outdated;

final readonly class Range
{
    /**
     * @param list<string> $constraints
     */
    public function __construct(
        public string $owner,
        public string $package,
        public array $constraints,
    ) {}
}
