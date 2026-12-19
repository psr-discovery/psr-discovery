<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

final readonly class Result
{
    /**
     * @param list<string> $failures
     * @param array<string, string|null> $discovered
     * @param array<string, string> $versions
     * @param list<string> $notes
     */
    public function __construct(
        public Cell $cell,
        public Status $status,
        public array $failures = [],
        public array $discovered = [],
        public array $versions = [],
        public array $notes = [],
    ) {}

    /**
     * @param array<array-key, mixed> $report
     */
    public static function of(Cell $cell, array $report, bool $record): self
    {
        $discovered = self::texts($report['discovered'] ?? null);
        $failures = [];
        $notes = [];

        foreach ($record ? [] : $cell->expect as $method => $expected) {
            $found = $discovered[$method] ?? null;

            if (!self::matches($expected, $found)) {
                $failures[] = sprintf('%s: expected %s, found %s', $method, $expected ?? 'nothing', $found ?? 'nothing');
            }
        }

        $suggested = self::texts($report['suggested'] ?? null);

        foreach ($record ? [] : $cell->suggest as $method => $expected) {
            $found = $suggested[$method] ?? null;

            if ($expected !== $found) {
                $failures[] = sprintf('%s: expected the suggestion %s, found %s', $method, $expected, $found ?? 'none');
            }
        }

        foreach (self::checks($report['checks'] ?? null) as [$name, $passed, $detail]) {
            if (false === $passed) {
                $failures[] = '' === $detail ? $name : "{$name}: {$detail}";
            }

            if (null === $passed) {
                $notes[] = "skipped {$name}: {$detail}";
            }
        }

        return new self($cell, [] === $failures ? Status::Passed : Status::Failed, $failures, $discovered, array_filter(self::texts($report['versions'] ?? null), static fn(?string $version): bool => null !== $version), $notes);
    }

    /**
     * @return array{string, bool|null, string}
     */
    private static function check(mixed $check): array
    {
        $check = is_array($check) ? $check : [];

        return [self::text($check['name'] ?? null) ?? 'an unreadable check', self::passed(array_key_exists('passed', $check) ? $check['passed'] : false), self::text($check['detail'] ?? null) ?? ''];
    }

    /**
     * @return list<array{string, bool|null, string}>
     */
    private static function checks(mixed $checks): array
    {
        $checks = is_array($checks) ? $checks : [];
        $entries = [];

        foreach (array_keys($checks) as $position) {
            $entries[] = self::check($checks[$position]);
        }

        return $entries;
    }

    private static function matches(?string $expected, ?string $found): bool
    {
        if (null === $expected || null === $found || !str_contains($expected, '*')) {
            return $expected === $found;
        }

        return 1 === preg_match('/^' . str_replace('\\*', '.*', preg_quote($expected, '/')) . '$/D', $found);
    }

    private static function passed(mixed $value): ?bool
    {
        return null === $value || is_bool($value) ? $value : false;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * @return array<string, string|null>
     */
    private static function texts(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $texts = [];

        foreach (array_keys($value) as $key) {
            $texts[(string) $key] = self::text($value[$key]);
        }

        return $texts;
    }
}
