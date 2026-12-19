<?php

declare(strict_types=1);

return [
    'description' => 'A booted Symfony kernel with the bundle registered, the console that runs its command, and the PSR-18 and PSR-17 packages the HTTP client documentation asks for.',
    'require' => [
        'nyholm/psr7' => '^1.0',
        'psr/http-client' => '^1.0',
    ],
    'bootstrap' => 'apps/symfony.php',
    'app' => 'apps/explain.php',
    'expect' => [
        'cache' => 'Symfony\Component\Cache\Adapter\FilesystemAdapter from the container',
        'clock' => 'Symfony\Component\Clock\Clock from the container',
        'container' => 'Container*\IntegrationKernelProdContainer from the container',
        'eventDispatcher' => 'Symfony\Component\EventDispatcher\EventDispatcher from the container',
        'httpClient' => 'Symfony\Component\HttpClient\Psr18Client from the container',
        'httpFactories' => 'Nyholm\Psr7\Factory\Psr17Factory from nyholm/psr7',
        'logger' => 'Symfony\Component\HttpKernel\Log\Logger from the container',
    ],
    'versions' => [
        '6' => ['require' => ['symfony/framework-bundle' => '^6.4', 'symfony/console' => '^6.4', 'symfony/http-client' => '^6.4', 'symfony/clock' => '^6.4']],
        '7' => ['require' => ['symfony/framework-bundle' => '^7.4', 'symfony/console' => '^7.4', 'symfony/http-client' => '^7.4', 'symfony/clock' => '^7.4']],
        '8' => [
            'require' => ['symfony/framework-bundle' => '^8.0', 'symfony/console' => '^8.0', 'symfony/http-client' => '^8.0', 'symfony/clock' => '^8.0'],
            'expect' => ['eventDispatcher' => 'Symfony\Component\EventDispatcher\CompiledEventDispatcher from the container'],
        ],
    ],
];
