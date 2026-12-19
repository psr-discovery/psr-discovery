<?php

declare(strict_types=1);

return [
    'description' => 'Neos Flow, which installs version 1 of the PSR-11 interfaces.',
    'expect' => [
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
    ],
    'versions' => [
        '8' => ['require' => ['neos/flow' => '^8.0']],
        '9' => ['require' => ['neos/flow' => '^9.0']],
    ],
];
