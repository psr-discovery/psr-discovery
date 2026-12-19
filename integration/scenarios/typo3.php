<?php

declare(strict_types=1);

return [
    'description' => 'The TYPO3 core.',
    'expect' => [
        'clock' => 'Symfony\Component\Clock\Clock from symfony/clock',
        'httpClient' => 'GuzzleHttp\Client from guzzlehttp/guzzle',
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
    ],
    'versions' => [
        '12' => ['require' => ['typo3/cms-core' => '^12.0']],
        '13' => ['require' => ['typo3/cms-core' => '^13.0']],
        '14' => ['require' => ['typo3/cms-core' => '^14.0']],
    ],
];
