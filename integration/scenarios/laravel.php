<?php

declare(strict_types=1);

return [
    'description' => 'A booted Laravel application. Package discovery registers the bridge, which attaches the application container.',
    'bootstrap' => 'apps/laravel.php',
    'app' => 'apps/explain.php',
    'expect' => [
        'clock' => 'Carbon\FactoryImmutable from nesbot/carbon',
        'container' => 'Illuminate\Foundation\Application from the container',
        'httpClient' => 'GuzzleHttp\Client from guzzlehttp/guzzle',
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
        'logger' => 'Illuminate\Log\LogManager from the container',
        'simpleCache' => 'Illuminate\Cache\Repository from the container',
    ],
    'versions' => [
        '12' => ['require' => ['laravel/framework' => '^12.0']],
        '13' => ['require' => ['laravel/framework' => '^13.0']],
    ],
];
