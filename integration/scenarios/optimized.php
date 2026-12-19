<?php

declare(strict_types=1);

return [
    'description' => 'Laravel installed with the flags of a deployment. What it holds is discovery under an authoritative class map.',
    'require' => ['laravel/framework' => '^13.0'],
    'composer' => ['--no-dev', '--classmap-authoritative'],
    'bootstrap' => 'apps/laravel.php',
    'expect' => [
        'clock' => 'Carbon\FactoryImmutable from nesbot/carbon',
        'container' => 'Illuminate\Foundation\Application from the container',
        'httpClient' => 'GuzzleHttp\Client from guzzlehttp/guzzle',
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
        'logger' => 'Illuminate\Log\LogManager from the container',
        'simpleCache' => 'Illuminate\Cache\Repository from the container',
    ],
];
