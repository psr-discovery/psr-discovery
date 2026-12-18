<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Matrix;

use InvalidArgumentException;
use ReflectionClass;
use ReflectionMethod;

final class Cells
{
    /**
     * @param array<string, list<array{package: string, constraint: string, build: string, testing: bool, bounds: list<array{string, string, string, string}>}>> $builds
     *
     * @return list<Cell>
     */
    public static function from(array $builds): array
    {
        $groups = [];

        foreach ($builds as $interface => $entries) {
            foreach ($entries as $entry) {
                foreach (explode('||', $entry['constraint']) as $term) {
                    $key = $entry['package'] . ' ' . trim($term);
                    $groups[$key] ??= ['package' => $entry['package'], 'term' => trim($term), 'builds' => []];
                    $groups[$key]['builds'][$entry['build']]['interfaces'][] = $interface;
                    $groups[$key]['builds'][$entry['build']]['testing'] = $entry['testing'];
                }
            }
        }

        $cells = [];

        foreach ($groups as $group) {
            $engine = array_any(array_keys($group['builds']), static fn(string $build): bool => ReflectionMethod::createFromMethodName($build)->getNumberOfParameters() > 0);
            $interfaces = array_merge(...array_values(array_map(static fn(array $build): array => $build['interfaces'], $group['builds'])));
            $requires = array_values(array_unique(array_filter(array_map(self::owner(...), $interfaces), static fn(?string $package): bool => null !== $package)));

            foreach ([false, true] as $lowest) {
                $cells[] = new Cell($group['package'], $group['term'], $lowest, $group['builds'], $engine, $requires);
            }
        }

        usort($cells, static fn(Cell $a, Cell $b): int => strcmp($a->id(), $b->id()));

        return $cells;
    }

    private static function owner(string $interface): ?string
    {
        if (!interface_exists($interface)) {
            return null;
        }

        return 1 === preg_match('#/vendor/([^/]+/[^/]+)/#', (string) new ReflectionClass($interface)->getFileName(), $match) ? $match[1] : null;
    }

    /**
     * @param list<Cell> $cells
     *
     * @return list<Cell>
     */
    public static function shard(array $cells, int $index, int $count): array
    {
        if ($index < 1 || $index > $count) {
            throw new InvalidArgumentException("Shard {$index}/{$count} does not exist.");
        }

        return array_values(array_filter($cells, static fn(int $position): bool => $position % $count === $index - 1, ARRAY_FILTER_USE_KEY));
    }

    /**
     * @param list<Cell> $cells
     * @param list<string> $builds
     *
     * @return list<Cell>
     */
    public static function only(array $cells, array $builds): array
    {
        return array_values(array_filter($cells, static fn(Cell $cell): bool => [] !== array_intersect(array_keys($cell->builds), $builds)));
    }
}
