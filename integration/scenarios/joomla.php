<?php

declare(strict_types=1);

return [
    'description' => 'The Joomla Framework packages an application is built from.',
    'expect' => [
        'httpClient' => 'Joomla\Http\Http from joomla/http',
        'httpRequestFactory' => 'Laminas\Diactoros\RequestFactory from laminas/laminas-diactoros',
        'httpResponseFactory' => 'Laminas\Diactoros\ResponseFactory from laminas/laminas-diactoros',
        'httpServerRequestFactory' => 'Laminas\Diactoros\ServerRequestFactory from laminas/laminas-diactoros',
        'httpStreamFactory' => 'Laminas\Diactoros\StreamFactory from laminas/laminas-diactoros',
        'httpUploadedFileFactory' => 'Laminas\Diactoros\UploadedFileFactory from laminas/laminas-diactoros',
        'httpUriFactory' => 'Laminas\Diactoros\UriFactory from laminas/laminas-diactoros',
    ],
    'versions' => [
        '4' => [
            'require' => [
                'joomla/application' => '^4.0',
                'joomla/di' => '^4.0',
                'joomla/http' => '^4.0',
            ],
        ],
    ],
];
