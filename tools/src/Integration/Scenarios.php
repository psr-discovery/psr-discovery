<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

final class Scenarios
{
    private const array KEYS = ['app', 'bootstrap', 'composer', 'description', 'expect', 'extra', 'php', 'plugins', 'replace', 'require', 'skip', 'suggest', 'testing'];

    /**
     * @return array<string, array<string, list<string>>>
     */
    public static function frameworks(string $directory): array
    {
        $frameworks = [];

        foreach (self::files($directory) as $name => $scenario) {
            $versions = self::versions($name, $scenario);

            foreach (array_keys($versions) as $version) {
                $require = self::strings(self::map("{$name}-{$version}", 'require', $versions[$version]['require'] ?? [], false));
                $package = array_key_first($require);

                if (null !== $package) {
                    $frameworks[$name][$package][] = $require[$package];
                }
            }
        }

        return $frameworks;
    }

    /**
     * @return list<Cell>
     */
    public static function load(string $directory): array
    {
        $cells = [];

        foreach (self::files($directory) as $name => $scenario) {
            $versions = self::versions($name, $scenario);
            unset($scenario['versions']);

            foreach (array_keys($versions) as $version) {
                $cells[] = self::cell($directory, '' === (string) $version ? $name : "{$name}-{$version}", $name, self::known($name, $scenario), $versions[$version]);
            }
        }

        return $cells;
    }

    /**
     * @param list<Cell> $cells
     * @param list<string> $filters
     *
     * @return list<Cell>
     */
    public static function only(array $cells, array $filters): array
    {
        if ([] === $filters) {
            return $cells;
        }

        $matches = static fn(Cell $cell, string $filter): bool => $filter === $cell->id || $filter === $cell->scenario || fnmatch($filter, $cell->id);
        $unmatched = array_filter($filters, static fn(string $filter): bool => !array_any($cells, static fn(Cell $cell): bool => $matches($cell, $filter)));

        if ([] !== $unmatched) {
            throw new InvalidScenario('No scenario matches ' . implode(', ', $unmatched) . '.');
        }

        return array_values(array_filter($cells, static fn(Cell $cell): bool => array_any($filters, static fn(string $filter): bool => $matches($cell, $filter))));
    }

    /**
     * @param list<Cell> $cells
     *
     * @return list<Cell>
     */
    public static function shard(array $cells, int $index, int $count): array
    {
        if ($index < 1 || $index > $count) {
            throw new InvalidScenario("Shard {$index}/{$count} does not exist.");
        }

        return array_values(array_filter($cells, static fn(int $position): bool => $position % $count === $index - 1, ARRAY_FILTER_USE_KEY));
    }

    /**
     * @param array<array-key, mixed> $scenario
     * @param array<array-key, mixed> $overrides
     */
    private static function cell(string $directory, string $id, string $name, array $scenario, array $overrides): Cell
    {
        $overrides = self::known($id, $overrides);
        $value = static fn(string $key): mixed => array_key_exists($key, $overrides) ? $overrides[$key] : ($scenario[$key] ?? null);
        $merged = static fn(string $key, bool $nullable = false): array => [...self::map($id, $key, $scenario[$key] ?? [], $nullable), ...self::map($id, $key, $overrides[$key] ?? [], $nullable)];
        [$minimum, $maximum] = self::range($id, $value('php') ?? ['8.5', null]);

        return new Cell(
            $id,
            $name,
            self::text($id, 'description', $value('description') ?? $name),
            self::strings($merged('require')),
            self::expectations($id, $merged('expect', true)),
            $minimum,
            $maximum,
            self::strings($merged('replace')),
            self::items($id, 'composer', $value('composer') ?? []),
            self::items($id, 'plugins', $value('plugins') ?? []),
            self::script($directory, $id, 'bootstrap', $value('bootstrap')),
            self::script($directory, $id, 'app', $value('app')),
            self::skips($id, self::strings($merged('skip'))),
            self::flag($id, $value('testing') ?? false),
            self::collection($value('extra') ?? [], "{$id}: extra must be an array."),
            self::suggestions($id, self::strings($merged('suggest'))),
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function collection(mixed $value, string $message): array
    {
        return is_array($value) ? $value : throw new InvalidScenario($message);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    private static function files(string $directory): array
    {
        $files = glob("{$directory}/scenarios/*.php");
        $scenarios = [];

        foreach (false === $files ? [] : $files as $file) {
            $name = basename($file, '.php');
            $scenarios[$name] = self::collection((static fn(string $file): mixed => require $file)($file), "{$name}: the file must return an array.");
        }

        return $scenarios;
    }

    /**
     * @param array<string, string|null> $expect
     *
     * @return array<string, string|null>
     */
    private static function expectations(string $id, array $expect): array
    {
        $methods = array_keys(Suite::interfaces());
        $factories = Suite::factories();
        $unknown = array_diff(array_keys($expect), $methods, ['httpFactories']);

        if ([] !== $unknown) {
            throw new InvalidScenario("{$id}: expect names unknown methods: " . implode(', ', $unknown) . '.');
        }

        $resolved = [];

        foreach ($methods as $method) {
            $resolved[$method] = array_key_exists($method, $expect) ? $expect[$method] : (in_array($method, $factories, true) ? ($expect['httpFactories'] ?? null) : null);
        }

        return $resolved;
    }

    private static function flag(string $id, mixed $value): bool
    {
        return is_bool($value) ? $value : throw new InvalidScenario("{$id}: testing must be true or false.");
    }

    /**
     * @return list<string>
     */
    private static function items(string $id, string $key, mixed $value): array
    {
        $message = "{$id}: {$key} must be a list of strings.";
        $value = self::collection($value, $message);
        $items = [];

        foreach (array_keys($value) as $position) {
            $items[] = is_int($position) && is_string($value[$position]) ? $value[$position] : throw new InvalidScenario($message);
        }

        return array_is_list($value) ? $items : throw new InvalidScenario($message);
    }

    /**
     * @param array<array-key, mixed> $definition
     *
     * @return array<array-key, mixed>
     */
    private static function known(string $id, array $definition): array
    {
        $unknown = array_diff(array_map(strval(...), array_keys($definition)), self::KEYS);

        return [] === $unknown ? $definition : throw new InvalidScenario("{$id}: unknown keys: " . implode(', ', $unknown) . '.');
    }

    /**
     * @return array<string, string|null>
     */
    private static function map(string $id, string $key, mixed $value, bool $nullable): array
    {
        $message = $nullable ? "{$id}: {$key} must map each method to a string or null." : "{$id}: {$key} must map names to strings.";
        $value = self::collection($value, $message);
        $map = [];

        foreach (array_keys($value) as $name) {
            $map[(string) $name] = is_string($value[$name]) || $nullable && null === $value[$name] ? $value[$name] : throw new InvalidScenario($message);
        }

        return $map;
    }

    /**
     * @return array{string, string|null}
     */
    private static function range(string $id, mixed $php): array
    {
        $message = "{$id}: php must be [lowest, highest] such as ['8.5', '8.6'], or [lowest, null] where no version is too new.";
        $php = self::collection($php, $message);

        if (2 !== count($php) || !array_is_list($php)) {
            throw new InvalidScenario($message);
        }

        $minimum = self::version($php[0], $message);
        $maximum = null === $php[1] ? null : self::version($php[1], $message);

        return null === $maximum || version_compare($minimum, $maximum, '<=') ? [$minimum, $maximum] : throw new InvalidScenario($message);
    }

    private static function script(string $directory, string $id, string $key, mixed $path): ?string
    {
        if (null === $path) {
            return null;
        }

        $path = self::text($id, $key, $path);

        return is_file("{$directory}/{$path}") ? "{$directory}/{$path}" : throw new InvalidScenario("{$id}: {$path} does not exist.");
    }

    /**
     * @param array<string, string> $skip
     *
     * @return array<string, string>
     */
    private static function skips(string $id, array $skip): array
    {
        $unknown = array_diff(array_keys($skip), array_keys(Suite::interfaces()));

        return [] === $unknown ? $skip : throw new InvalidScenario("{$id}: skip names unknown methods: " . implode(', ', $unknown) . '.');
    }

    /**
     * @param array<string, string|null> $map
     *
     * @return array<string, string>
     */
    private static function strings(array $map): array
    {
        return array_filter($map, static fn(?string $value): bool => null !== $value);
    }

    /**
     * @param array<string, string> $suggest
     *
     * @return array<string, string>
     */
    private static function suggestions(string $id, array $suggest): array
    {
        $unknown = array_diff(array_keys($suggest), array_keys(Suite::interfaces()), ['httpFactories']);

        if ([] !== $unknown) {
            throw new InvalidScenario("{$id}: suggest names unknown methods: " . implode(', ', $unknown) . '.');
        }

        $resolved = [];

        foreach (array_keys(Suite::interfaces()) as $method) {
            $package = $suggest[$method] ?? (in_array($method, Suite::factories(), true) ? ($suggest['httpFactories'] ?? null) : null);

            if (null !== $package) {
                $resolved[$method] = $package;
            }
        }

        return $resolved;
    }

    private static function text(string $id, string $key, mixed $value): string
    {
        return is_string($value) ? $value : throw new InvalidScenario("{$id}: {$key} must be a string.");
    }

    private static function version(mixed $value, string $message): string
    {
        return is_string($value) && 1 === preg_match('/^\d+\.\d+$/', $value) ? $value : throw new InvalidScenario($message);
    }

    /**
     * @param array<array-key, mixed> $scenario
     *
     * @return array<array-key, array<array-key, mixed>>
     */
    private static function versions(string $name, array $scenario): array
    {
        if (!array_key_exists('versions', $scenario)) {
            return ['' => []];
        }

        $message = "{$name}: versions must map each version to an array.";
        $declared = self::collection($scenario['versions'], $message);
        $versions = [];

        foreach (array_keys($declared) as $version) {
            $versions[$version] = self::collection($declared[$version], $message);
        }

        return $versions;
    }
}
