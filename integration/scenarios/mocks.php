<?php

declare(strict_types=1);

return [
    'description' => 'The PSR mocks next to Guzzle with testing on, as in the test suite of a library.',
    'require' => [
        'psr-mock/http' => '^1.0',
        'guzzlehttp/guzzle' => '^7.0 || ^8.0',
    ],
    'testing' => true,
    'skip' => ['httpClient' => 'A mock answers from a queue and sends nothing.'],
    'expect' => [
        'httpClient' => 'PsrMock\Psr18\Client from psr-mock/http-client-implementation',
        'httpRequestFactory' => 'PsrMock\Psr17\RequestFactory from psr-mock/http-factory-implementation',
        'httpResponseFactory' => 'PsrMock\Psr17\ResponseFactory from psr-mock/http-factory-implementation',
        'httpServerRequestFactory' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
        'httpStreamFactory' => 'PsrMock\Psr17\StreamFactory from psr-mock/http-factory-implementation',
        'httpUploadedFileFactory' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
        'httpUriFactory' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
    ],
];
