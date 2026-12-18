<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Matrix;

final readonly class Result
{
    public function __construct(
        public Cell $cell,
        public Status $status,
        public ?string $version = null,
        public bool $override = false,
        public string $detail = '',
    ) {}
}
