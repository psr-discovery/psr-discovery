<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Outdated;

final readonly class Release
{
    public function __construct(
        public bool $published,
        public ?string $newest = null,
        public bool|string $abandoned = false,
    ) {}
}
