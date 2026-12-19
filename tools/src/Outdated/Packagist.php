<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Outdated;

use Closure;
use Composer\Semver\Semver;
use Composer\Semver\VersionParser;
use RuntimeException;

final class Packagist
{
    /**
     * @var array<string, Release>
     */
    private array $releases = [];

    /**
     * @param Closure(string): ?string $fetch
     */
    public function __construct(
        private readonly Closure $fetch,
    ) {}

    public function checked(): int
    {
        return count($this->releases);
    }

    public function release(string $package): Release
    {
        return $this->releases[$package] ??= self::read($package, ($this->fetch)($package));
    }

    private static function read(string $package, ?string $body): Release
    {
        if (null === $body) {
            return new Release(false);
        }

        $message = "The answer of Packagist for {$package} could not be read.";
        $releases = Json::map(Json::item(Json::item(json_decode($body, true), 'packages'), $package));

        if (null === $releases || !array_is_list($releases)) {
            throw new RuntimeException($message);
        }

        $stable = [];

        foreach (array_keys($releases) as $position) {
            $version = Json::text(Json::item($releases[$position], 'version')) ?? throw new RuntimeException($message);

            if ('stable' === VersionParser::parseStability($version)) {
                $stable[] = $version;
            }
        }

        return new Release(true, [] === $stable ? null : Semver::rsort($stable)[0], self::abandoned(Json::item($releases[0] ?? null, 'abandoned')));
    }

    private static function abandoned(mixed $flag): bool|string
    {
        return is_string($flag) && '' !== $flag ? $flag : null !== $flag && false !== $flag;
    }
}
