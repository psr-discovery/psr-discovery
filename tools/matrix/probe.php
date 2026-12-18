<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use PsrDiscovery\Discovery;

require $argv[1];

/** @var array{package: string, builds: array<string, array{interfaces: list<string>, testing: bool}>} $cell */
$cell = json_decode($argv[2], true, flags: JSON_THROW_ON_ERROR);
$discovery = new Discovery();

foreach ($cell['builds'] as $build => $spec) {
    $method = ReflectionMethod::createFromMethodName($build);

    try {
        $instance = 0 === $method->getNumberOfParameters() ? $method->invoke(null) : $method->invoke(null, $discovery);
    } catch (Throwable $exception) {
        echo json_encode(['error' => "{$build} threw " . $exception::class . ": {$exception->getMessage()}"], JSON_UNESCAPED_SLASHES), PHP_EOL;

        exit(1);
    }

    foreach ($spec['interfaces'] as $interface) {
        if (!$instance instanceof $interface) {
            echo json_encode(['error' => "{$build} returned " . get_debug_type($instance) . ", which is not {$interface}."], JSON_UNESCAPED_SLASHES), PHP_EOL;

            exit(1);
        }
    }
}

echo json_encode(['version' => InstalledVersions::getPrettyVersion($cell['package'])]), PHP_EOL;
