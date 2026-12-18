<?php

declare(strict_types=1);

$bundles = is_file(__DIR__ . '/config/bundles.php') ? require __DIR__ . '/config/bundles.php' : [];

if (($bundles['PsrDiscovery\\PsrDiscoveryBundle'] ?? null) !== ['all' => true]) {
    echo 'Symfony Flex did not register PsrDiscovery\PsrDiscoveryBundle.', PHP_EOL;
    var_export($bundles);
    echo PHP_EOL;

    exit(1);
}

echo 'Symfony Flex registered PsrDiscovery\PsrDiscoveryBundle.', PHP_EOL;
