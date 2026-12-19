<?php

declare(strict_types=1);

return [
    'description' => 'The Spiral framework, with the PSR-7 bridge its application skeleton asks for.',
    'expect' => [
        'httpFactories' => 'Nyholm\Psr7\Factory\Psr17Factory from nyholm/psr7',
    ],
    'versions' => [
        '3' => [
            'require' => [
                'spiral/framework' => '^3.0',
                'spiral/nyholm-bridge' => '^1.0',
            ],
        ],
    ],
];
