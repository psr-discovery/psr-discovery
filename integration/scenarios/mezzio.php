<?php

declare(strict_types=1);

return [
    'description' => 'Mezzio, with the packages its application skeleton asks for.',
    'expect' => [
        'httpRequestFactory' => 'Laminas\Diactoros\RequestFactory from laminas/laminas-diactoros',
        'httpResponseFactory' => 'Laminas\Diactoros\ResponseFactory from laminas/laminas-diactoros',
        'httpServerRequestFactory' => 'Laminas\Diactoros\ServerRequestFactory from laminas/laminas-diactoros',
        'httpStreamFactory' => 'Laminas\Diactoros\StreamFactory from laminas/laminas-diactoros',
        'httpUploadedFileFactory' => 'Laminas\Diactoros\UploadedFileFactory from laminas/laminas-diactoros',
        'httpUriFactory' => 'Laminas\Diactoros\UriFactory from laminas/laminas-diactoros',
    ],
    'versions' => [
        '3' => [
            'require' => [
                'mezzio/mezzio' => '^3.0',
                'laminas/laminas-diactoros' => '^3.0',
                'laminas/laminas-servicemanager' => '^3.0 || ^4.0',
            ],
        ],
    ],
];
