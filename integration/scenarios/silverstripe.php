<?php

declare(strict_types=1);

return [
    'description' => 'The Silverstripe framework.',
    'bootstrap' => 'apps/silverstripe.php',
    'expect' => [
        'httpClient' => 'GuzzleHttp\Client from guzzlehttp/guzzle',
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
    ],
    'versions' => [
        '5' => ['require' => ['silverstripe/framework' => '^5.0']],
        '6' => ['require' => ['silverstripe/framework' => '^6.0']],
    ],
];
