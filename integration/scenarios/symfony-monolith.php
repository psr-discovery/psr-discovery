<?php

declare(strict_types=1);

return [
    'description' => 'The Symfony monolith, not booted. It replaces every component, so this holds what the providers build from packages that are installed only as replacements.',
    'require' => [
        'symfony/symfony' => '^8.0',
        'nyholm/psr7' => '^1.0',
        'psr/http-client' => '^1.0',
    ],
    'expect' => [
        'clock' => 'Symfony\Component\Clock\Clock from symfony/clock',
        'httpClient' => 'Symfony\Component\HttpClient\Psr18Client from symfony/http-client',
        'httpFactories' => 'Nyholm\Psr7\Factory\Psr17Factory from nyholm/psr7',
    ],
];
