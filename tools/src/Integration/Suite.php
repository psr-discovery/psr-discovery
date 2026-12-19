<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

use PsrDiscovery\Discover;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

final class Suite
{
    /**
     * @return list<string>
     */
    public static function factories(): array
    {
        return array_values(array_filter(array_keys(self::interfaces()), static fn(string $method): bool => str_ends_with($method, 'Factory')));
    }

    /**
     * @return array<string, string>
     */
    public static function interfaces(): array
    {
        $interfaces = [];

        foreach (new ReflectionClass(Discover::class)->getMethods(ReflectionMethod::IS_STATIC) as $method) {
            $type = $method->getReturnType();

            if ($method->isPublic() && 0 === $method->getNumberOfParameters() && $type instanceof ReflectionNamedType && str_starts_with($type->getName(), 'Psr\\')) {
                $interfaces[$method->getName()] = $type->getName();
            }
        }

        ksort($interfaces);

        return $interfaces;
    }
}
