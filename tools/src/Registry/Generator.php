<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Registry;

use Composer\Semver\Interval;
use Composer\Semver\Intervals;
use Composer\Semver\VersionParser;
use PsrDiscovery\Discovery;
use PsrDiscovery\Internal\Builds;
use PsrDiscovery\Internal\Hint;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use UnexpectedValueException;

final readonly class Generator
{
    /**
     * @param list<string> $classes
     */
    public function __construct(public array $classes) {}

    /**
     * @return list<string>
     */
    public static function scan(string $directory, string $namespace): array
    {
        $files = glob($directory . '/*.php');
        $files = false === $files ? [] : $files;
        sort($files);

        return array_map(static fn(string $file): string => $namespace . '\\' . basename($file, '.php'), $files);
    }

    /**
     * @return array{
     *     builds: array<string, list<array{package: string, constraint: string, build: string, testing: bool, bounds: list<array{string, string, string, string}>, with?: list<string>}>>,
     *     hints: array<string, list<array{package: string, constraint: string, bounds: list<array{string, string, string, string}>}>>
     * }
     */
    public function registry(): array
    {
        $builds = [];
        $hints = [];

        foreach ($this->classes as $class) {
            if (!class_exists($class)) {
                throw new InvalidProvider("{$class} is not a class.");
            }

            $reflection = new ReflectionClass($class);

            foreach ($reflection->getAttributes(Hint::class) as $attribute) {
                $hint = $attribute->newInstance();
                $hints[$hint->interface][] = ['package' => $hint->package, 'constraint' => $hint->constraint, 'bounds' => self::bounds($hint->constraint, $class)];
            }

            foreach ($reflection->getMethods() as $method) {
                foreach ($method->getAttributes(Builds::class) as $attribute) {
                    $build = $attribute->newInstance();
                    $where = "{$class}::{$method->name}()";
                    $interfaces = (array) $build->interfaces;
                    self::check($method, $interfaces, $where);
                    $entry = [
                        'package' => $build->package,
                        'constraint' => $build->constraint,
                        'build' => "{$class}::{$method->name}",
                        'testing' => $build->testing,
                        'bounds' => self::bounds($build->constraint, $where),
                        ...self::companions($build, $where),
                    ];

                    foreach ($interfaces as $interface) {
                        $builds[$interface][] = $entry;
                    }
                }
            }
        }

        return ['builds' => $builds, 'hints' => $hints];
    }

    public function render(string $namespace, string $class): string
    {
        $registry = $this->registry();

        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace};\n\nfinal class {$class}\n{\n"
            . '    public const array BUILDS = ' . self::export($registry['builds'], 1) . ";\n\n"
            . '    public const array HINTS = ' . self::export($registry['hints'], 1) . ";\n}\n";
    }

    /**
     * @param list<string> $interfaces
     */
    private static function check(ReflectionMethod $method, array $interfaces, string $where): void
    {
        if ([] === $interfaces) {
            throw new InvalidProvider("{$where} must build at least one interface.");
        }

        if (!$method->isPublic() || !$method->isStatic()) {
            throw new InvalidProvider("{$where} must be public and static.");
        }

        $type = $method->getReturnType();
        $declared = match (true) {
            $type instanceof ReflectionNamedType && !$type->allowsNull() => [$type->getName()],
            $type instanceof ReflectionIntersectionType => array_map(static fn(ReflectionNamedType $type): string => $type->getName(), $type->getTypes()),
            default => null,
        };
        $expected = $interfaces;
        sort($expected);

        if (null !== $declared) {
            sort($declared);
        }

        if ($declared !== $expected) {
            throw new InvalidProvider("{$where} must return " . implode('&', $interfaces) . '; it declares ' . ($type instanceof ReflectionType ? (string) $type : 'nothing') . '.');
        }

        $parameters = $method->getParameters();
        $parameter = $parameters[0] ?? null;
        $accepted = null === $parameter || (1 === count($parameters) && $parameter->getType() instanceof ReflectionNamedType && Discovery::class === $parameter->getType()->getName());

        if (!$accepted) {
            throw new InvalidProvider("{$where} may take only one parameter, of type " . Discovery::class . '.');
        }
    }

    /**
     * @return list<array{string, string, string, string}>
     */
    private static function bounds(string $constraint, string $where): array
    {
        try {
            $intervals = Intervals::get(new VersionParser()->parseConstraints($constraint));
        } catch (UnexpectedValueException) {
            throw new InvalidProvider("{$where}: the constraint \"{$constraint}\" is not valid.");
        }

        if ([] !== $intervals['branches']['names'] || $intervals['branches']['exclude']) {
            throw new InvalidProvider("{$where}: the constraint \"{$constraint}\" matches branches; use version ranges only.");
        }

        return array_values(array_map(static fn(Interval $interval): array => [
            $interval->getStart()->getVersion(),
            $interval->getStart()->getOperator(),
            $interval->getEnd()->getVersion(),
            $interval->getEnd()->getOperator(),
        ], $intervals['numeric']));
    }

    /**
     * @return array{with?: list<string>}
     */
    private static function companions(Builds $build, string $where): array
    {
        foreach ($build->with as $position => $package) {
            if (1 !== preg_match('{^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*$}D', $package)) {
                throw new InvalidProvider("{$where}: \"{$package}\" is not a package name.");
            }

            if ($package === $build->package) {
                throw new InvalidProvider("{$where}: {$package} cannot be its own companion.");
            }

            if (array_search($package, $build->with, true) !== $position) {
                throw new InvalidProvider("{$where}: \"{$package}\" is named twice.");
            }
        }

        return [] === $build->with ? [] : ['with' => $build->with];
    }

    private static function export(mixed $value, int $depth): string
    {
        if (!is_array($value)) {
            return var_export($value, true);
        }

        if ([] === $value) {
            return '[]';
        }

        $list = array_is_list($value);

        if ($list && [] === array_filter($value, is_array(...))) {
            return '[' . implode(', ', array_map(static fn(mixed $item): string => var_export($item, true), $value)) . ']';
        }

        $indent = str_repeat('    ', $depth + 1);
        $lines = array_map(
            static fn(int|string $key, mixed $item): string => $indent . ($list ? '' : var_export($key, true) . ' => ') . self::export($item, $depth + 1) . ',',
            array_keys($value),
            $value,
        );

        return "[\n" . implode("\n", $lines) . "\n" . str_repeat('    ', $depth) . ']';
    }
}
