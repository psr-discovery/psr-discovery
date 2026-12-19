<?php

declare(strict_types=1);

return [
    'description' => 'The engine alone. Nothing is discovered, nothing fails, and each error suggests the first package that builds the interface.',
    'suggest' => [
        'cache' => 'cache/array-adapter',
        'clock' => 'nesbot/carbon',
        'httpClient' => 'guzzlehttp/guzzle',
        'httpFactories' => 'guzzlehttp/psr7',
        'simpleCache' => 'cache/array-adapter',
    ],
];
