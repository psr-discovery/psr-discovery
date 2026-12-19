<?php

declare(strict_types=1);

return [
    'description' => 'Slim 4, with the packages its application skeleton asks for.',
    'expect' => [
        'httpRequestFactory' => 'Slim\Psr7\Factory\RequestFactory from slim/psr7',
        'httpResponseFactory' => 'Slim\Psr7\Factory\ResponseFactory from slim/psr7',
        'httpServerRequestFactory' => 'Slim\Psr7\Factory\ServerRequestFactory from slim/psr7',
        'httpStreamFactory' => 'Slim\Psr7\Factory\StreamFactory from slim/psr7',
        'httpUploadedFileFactory' => 'Slim\Psr7\Factory\UploadedFileFactory from slim/psr7',
        'httpUriFactory' => 'Slim\Psr7\Factory\UriFactory from slim/psr7',
    ],
    'versions' => [
        '4' => [
            'require' => [
                'slim/slim' => '^4.0',
                'slim/psr7' => '^1.0',
                'php-di/php-di' => '^6.0 || ^7.0',
                'monolog/monolog' => '^2.0 || ^3.0',
            ],
        ],
    ],
];
