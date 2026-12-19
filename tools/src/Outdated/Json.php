<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Outdated;

final class Json
{
    public static function item(mixed $map, string $key): mixed
    {
        return is_array($map) ? $map[$key] ?? null : null;
    }

    /**
     * @return array<array-key, mixed>|null
     */
    public static function map(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }

    public static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
