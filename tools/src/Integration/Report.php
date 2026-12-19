<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

final readonly class Report
{
    /**
     * @param list<Result> $results
     */
    public function __construct(
        public array $results,
        public string $php,
    ) {}

    public function failed(): bool
    {
        return array_any($this->results, static fn(Result $result): bool => Status::Failed === $result->status);
    }

    public function markdown(): string
    {
        $order = array_flip(array_map(static fn(Status $status): string => $status->value, Status::cases()));
        $results = $this->results;
        $all = $this->results;
        usort($results, static fn(Result $a, Result $b): int => [$order[$a->status->value], $a->cell->id] <=> [$order[$b->status->value], $b->cell->id]);
        $count = static fn(Status $status): int => count(array_filter($all, static fn(Result $result): bool => $status === $result->status));
        $rows = array_map(static fn(Result $result): string => "| {$result->cell->id} | {$result->status->value} | " . self::installed($result->versions) . " |\n", $results);
        $details = array_map(static fn(Result $result): string => [] === [...$result->failures, ...$result->notes] ? '' : "\n### {$result->cell->id}\n\n~~~text\n" . implode("\n", [...$result->failures, ...$result->notes]) . "\n~~~\n", $results);

        return "## Integration on PHP {$this->php}\n\n"
            . "{$count(Status::Passed)} passed, {$count(Status::Failed)} failed, {$count(Status::Skipped)} skipped.\n\n"
            . "| Cell | Status | Installed |\n| --- | --- | --- |\n"
            . implode('', $rows)
            . implode('', $details);
    }

    /**
     * @param array<string, string> $versions
     */
    private static function installed(array $versions): string
    {
        $versions = array_filter($versions, static fn(string $package): bool => !str_starts_with($package, 'psr-discovery/'), ARRAY_FILTER_USE_KEY);
        $shown = array_slice($versions, 0, 3, true);
        $more = count($versions) - count($shown);

        return implode(', ', array_map(static fn(string $package, string $version): string => "{$package} {$version}", array_keys($shown), $shown)) . (0 === $more ? '' : " and {$more} more");
    }

    public static function recorded(Result $result): string
    {
        $factories = Suite::factories();
        $found = array_values(array_unique(array_map(static fn(string $method): ?string => $result->discovered[$method] ?? null, $factories)));
        $shared = 1 === count($found) ? $found[0] : null;
        $lines = [];

        foreach ($result->discovered as $method => $class) {
            if (null !== $class) {
                $lines[null !== $shared && in_array($method, $factories, true) ? 'httpFactories' : $method] = $class;
            }
        }

        return "{$result->cell->id}\n    'expect' => [\n" . implode('', array_map(static fn(string $method, string $class): string => "        '{$method}' => '{$class}',\n", array_keys($lines), $lines)) . "    ],\n";
    }
}
