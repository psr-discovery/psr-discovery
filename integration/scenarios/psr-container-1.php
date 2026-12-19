<?php

declare(strict_types=1);

return [
    'description' => 'A container attached through Host next to version 1.1 of the PSR-11 interfaces, which declare no return types. The manifest names the bootstrap vendor/bin/psr-discovery boots it with.',
    'extra' => [
        'psr-discovery' => [
            'bootstrap' => 'boot/application.php',
        ],
    ],
    'require' => [
        'psr/container' => '^1.1',
        'league/container' => '^4.2.3',
        'psr/log' => '^3.0',
    ],
    'bootstrap' => 'apps/league.php',
    'expect' => [
        'container' => 'League\Container\Container from the container',
        'logger' => 'Psr\Log\NullLogger from the container',
    ],
];
