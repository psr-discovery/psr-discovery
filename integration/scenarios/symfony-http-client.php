<?php

declare(strict_types=1);

return [
    'description' => 'The Symfony HTTP client with PSR-17 factories it cannot find by itself, so it works only with the factories discovery hands it. Adding nyholm/psr7 or php-http/discovery would defeat that.',
    'require' => [
        'symfony/http-client' => '*',
        'psr/http-client' => '^1.0',
        'guzzlehttp/psr7' => '^2.0',
    ],
    'expect' => [
        'httpClient' => 'Symfony\Component\HttpClient\Psr18Client from symfony/http-client',
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
    ],
];
