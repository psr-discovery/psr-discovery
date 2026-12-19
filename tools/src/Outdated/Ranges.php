<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Outdated;

use InvalidArgumentException;

final class Ranges
{
    /**
     * @param list<string> $files
     *
     * @return list<Range>
     */
    public static function manifests(array $files): array
    {
        $ranges = [];

        foreach ($files as $file) {
            $ranges = [...$ranges, ...self::manifest($file, json_decode((string) file_get_contents($file), true))];
        }

        return $ranges;
    }

    /**
     * @param list<array<string, list<array{package: string, constraint: string, ...}>>> $registries
     * @param array<string, string> $shortcuts
     *
     * @return list<Range>
     */
    public static function registry(array $registries, array $shortcuts): array
    {
        $owners = array_flip($shortcuts);
        $ranges = [];

        foreach ($registries as $registry) {
            foreach ($registry as $interface => $entries) {
                $owner = array_key_exists($interface, $owners) ? "{$owners[$interface]}()" : $interface;

                foreach ($entries as $entry) {
                    $key = "{$owner}: {$entry['package']}";
                    $known = array_key_exists($key, $ranges) ? $ranges[$key]->constraints : [];
                    $ranges[$key] = new Range($owner, $entry['package'], in_array($entry['constraint'], $known, true) ? $known : [...$known, $entry['constraint']]);
                }
            }
        }

        return array_values($ranges);
    }

    /**
     * @param array<string, array<string, list<string>>> $frameworks
     *
     * @return list<Range>
     */
    public static function scenarios(array $frameworks): array
    {
        $ranges = [];

        foreach ($frameworks as $scenario => $packages) {
            foreach ($packages as $package => $constraints) {
                $ranges[] = new Range("scenario {$scenario}", $package, $constraints);
            }
        }

        return $ranges;
    }

    /**
     * @return list<Range>
     */
    private static function manifest(string $file, mixed $manifest): array
    {
        $message = "{$file} is not a package manifest.";
        $name = Json::text(Json::item($manifest, 'name')) ?? throw new InvalidArgumentException($message);
        $require = Json::map(Json::item($manifest, 'require') ?? []) ?? throw new InvalidArgumentException($message);
        $ranges = [];

        foreach (array_keys($require) as $package) {
            $constraint = Json::text($require[$package]) ?? throw new InvalidArgumentException($message);

            if (is_string($package) && str_contains($package, '/') && !str_starts_with($package, 'psr-discovery/')) {
                $ranges[] = new Range($name, $package, [$constraint]);
            }
        }

        return $ranges;
    }
}
