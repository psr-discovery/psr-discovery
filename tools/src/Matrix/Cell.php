<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Matrix;

final readonly class Cell
{
    /**
     * @param array<string, array{interfaces: list<string>, testing: bool}> $builds
     * @param list<string> $requires
     */
    public function __construct(
        public string $package,
        public string $term,
        public bool $lowest,
        public array $builds,
        public bool $engine,
        public array $requires = [],
    ) {}

    public function id(): string
    {
        return "{$this->package} {$this->term} " . ($this->lowest ? 'lowest' : 'highest');
    }

    public function slug(): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($this->id())), '-');
    }
}
