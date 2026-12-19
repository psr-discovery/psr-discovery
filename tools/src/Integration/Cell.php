<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

final readonly class Cell
{
    /**
     * @param array<string, string> $require
     * @param array<string, string|null> $expect
     * @param array<string, string> $replace
     * @param list<string> $composer
     * @param list<string> $plugins
     * @param array<array-key, mixed> $extra
     * @param array<string, string> $skip
     * @param array<string, string> $suggest
     */
    public function __construct(
        public string $id,
        public string $scenario,
        public string $description,
        public array $require,
        public array $expect,
        public string $minimumPhp = '8.5',
        public ?string $maximumPhp = null,
        public array $replace = [],
        public array $composer = [],
        public array $plugins = [],
        public ?string $bootstrap = null,
        public ?string $app = null,
        public array $skip = [],
        public bool $testing = false,
        public array $extra = [],
        public array $suggest = [],
    ) {}

    public function runs(string $php): bool
    {
        return version_compare($php, $this->minimumPhp, '>=') && (null === $this->maximumPhp || version_compare($php, $this->maximumPhp, '<='));
    }
}
