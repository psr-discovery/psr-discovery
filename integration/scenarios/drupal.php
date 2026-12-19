<?php

declare(strict_types=1);

return [
    'description' => 'The Drupal core, not booted: the bridge is installed where it supports the core and claims nothing before Drupal has a container.',
    'expect' => [
        'httpClient' => 'GuzzleHttp\Client from guzzlehttp/guzzle',
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
    ],
    'versions' => [
        '10' => ['require' => ['drupal/core' => '^10.6', 'psr-discovery/drupal' => '2.x-dev']],
        '11' => ['require' => ['drupal/core' => '^11.0', 'psr-discovery/drupal' => '2.x-dev']],
        '12' => ['require' => ['drupal/core' => '^12.0']],
    ],
];
