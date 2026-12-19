<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Outdated;

use Composer\Semver\Semver;

final class Outdated
{
    /**
     * @var list<string>
     */
    public const array ABANDONED = [];

    /**
     * @var list<string>
     */
    public const array ACCEPTED = [];

    /**
     * @param list<Range> $ranges
     * @param list<string> $accepted
     * @param list<string> $abandoned
     */
    public static function check(array $ranges, Packagist $packagist, array $accepted, array $abandoned): Report
    {
        $owners = [];
        $matched = [];
        $kept = [];

        foreach ($ranges as $range) {
            $release = $packagist->release($range->package);
            $finding = self::finding($range, $release);
            $entry = "{$range->owner}: {$range->package}";

            if (null !== $finding && in_array($entry, $accepted, true)) {
                $matched[] = $entry;
            } elseif (null !== $finding) {
                $owners[$finding][] = $range->owner;
            }

            if (false !== $release->abandoned && in_array($range->package, $abandoned, true)) {
                $kept[] = $range->package;
            } elseif (false !== $release->abandoned) {
                $owners["{$range->package} is abandoned on Packagist" . (is_string($release->abandoned) ? " in favour of {$release->abandoned}" : '')][] = $range->owner;
            }
        }

        $findings = array_map(static fn(string $finding, array $names): string => "{$finding} (" . implode(', ', array_unique($names)) . ')', array_keys($owners), $owners);

        foreach (array_diff($accepted, $matched) as $entry) {
            $findings[] = "{$entry} is accepted as outside its range, and is not";
        }

        foreach (array_diff($abandoned, $kept) as $package) {
            $findings[] = "{$package} is accepted as abandoned, and is not";
        }

        sort($findings);

        return new Report($packagist->checked(), $findings);
    }

    private static function finding(Range $range, Release $release): ?string
    {
        if (!$release->published) {
            return "{$range->package} is not on Packagist";
        }

        $newest = $release->newest;

        if (null === $newest || array_any($range->constraints, static fn(string $constraint): bool => Semver::satisfies($newest, $constraint))) {
            return null;
        }

        return "{$range->package} {$newest} is outside " . implode(', ', $range->constraints);
    }
}
