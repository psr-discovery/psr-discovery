<?php

declare(strict_types=1);

return [
    'description' => 'Applications that lack an implementation. Nothing is discovered for it, and the error suggests the package that fits what is installed.',
    'versions' => [
        'symfony' => [
            'require' => ['symfony/framework-bundle' => '*'],
            'suggest' => ['clock' => 'symfony/clock', 'httpClient' => 'symfony/http-client', 'httpFactories' => 'nyholm/psr7'],
        ],
        'symfony-http-client' => [
            'require' => ['symfony/http-client' => '*', 'psr/http-client' => '^1.0'],
            'suggest' => ['clock' => 'nesbot/carbon', 'httpFactories' => 'nyholm/psr7'],
        ],
        'slim' => [
            'require' => ['slim/slim' => '^4.0'],
            'suggest' => ['httpClient' => 'guzzlehttp/guzzle', 'httpFactories' => 'slim/psr7'],
        ],
        'stratigility' => [
            'require' => ['laminas/laminas-stratigility' => '^4.0'],
            'suggest' => ['httpFactories' => 'laminas/laminas-diactoros'],
        ],
    ],
];
