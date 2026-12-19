<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Outdated;

final readonly class Report
{
    /**
     * @param list<string> $findings
     */
    public function __construct(
        public int $checked,
        public array $findings,
    ) {}

    public function failed(): bool
    {
        return [] !== $this->findings;
    }

    public function markdown(): string
    {
        if ([] === $this->findings) {
            return "## Outdated\n\n{$this->checked} packages checked. Every range allows the newest release, and no package is abandoned.\n";
        }

        return "## Outdated\n\n{$this->checked} packages checked.\n\n" . implode('', array_map(static fn(string $finding): string => "- {$finding}\n", $this->findings));
    }
}
