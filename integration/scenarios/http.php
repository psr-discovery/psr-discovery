<?php

declare(strict_types=1);

return [
    'description' => 'The HTTP package sending real requests to a local server, through the client and the factories discovery finds.',
    'require' => ['psr-discovery/http' => '2.x-dev'],
    'app' => 'apps/http.php',
    'versions' => [
        'guzzle' => [
            'require' => ['guzzlehttp/guzzle' => '^7.0 || ^8.0'],
            'expect' => [
                'httpClient' => 'GuzzleHttp\Client from guzzlehttp/guzzle',
                'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
            ],
        ],
        'symfony' => [
            'require' => ['symfony/http-client' => '*', 'nyholm/psr7' => '^1.0', 'psr/http-client' => '^1.0'],
            'expect' => [
                'httpClient' => 'Symfony\Component\HttpClient\Psr18Client from symfony/http-client',
                'httpFactories' => 'Nyholm\Psr7\Factory\Psr17Factory from nyholm/psr7',
            ],
        ],
    ],
];
