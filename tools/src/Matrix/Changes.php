<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Matrix;

final class Changes
{
    /**
     * @return list<string>
     */
    public static function builders(string $before, string $after, string $class): array
    {
        $old = self::blocks($before);
        $changed = [];

        foreach (self::blocks($after) as $method => $block) {
            if (($old[$method] ?? null) !== $block) {
                $changed[] = "{$class}::{$method}";
            }
        }

        return $changed;
    }

    /**
     * @return array<string, string>
     */
    private static function blocks(string $source): array
    {
        preg_match_all('/^    #\[Builds\(.*?^    public static function (\w+)\(.*?^    \}$/ms', $source, $matches, PREG_SET_ORDER);

        $blocks = [];

        foreach ($matches as $match) {
            $blocks[$match[1]] = $match[0];
        }

        return $blocks;
    }
}
