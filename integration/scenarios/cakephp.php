<?php

declare(strict_types=1);

return [
    'description' => 'A CakePHP application that loads the plugin through config/plugins.php, with a log and a cache configured, and runs its console command.',
    'bootstrap' => 'apps/cakephp.php',
    'app' => 'apps/explain.php',
    'expect' => [
        'clock' => 'Cake\Chronos\ClockFactory from cakephp/chronos',
        'container' => 'Cake\Core\Container from the container',
        'httpClient' => 'Cake\Http\Client from cakephp/http',
        'httpRequestFactory' => 'Laminas\Diactoros\RequestFactory from laminas/laminas-diactoros',
        'httpResponseFactory' => 'Laminas\Diactoros\ResponseFactory from laminas/laminas-diactoros',
        'httpServerRequestFactory' => 'Laminas\Diactoros\ServerRequestFactory from laminas/laminas-diactoros',
        'httpStreamFactory' => 'Laminas\Diactoros\StreamFactory from laminas/laminas-diactoros',
        'httpUploadedFileFactory' => 'Laminas\Diactoros\UploadedFileFactory from laminas/laminas-diactoros',
        'httpUriFactory' => 'Laminas\Diactoros\UriFactory from laminas/laminas-diactoros',
        'logger' => 'PsrDiscovery\CakePHP\CakeLogger from the container',
        'simpleCache' => 'Cake\Cache\Engine\ArrayEngine from the container',
    ],
    'versions' => [
        '5' => ['require' => ['cakephp/cakephp' => '^5.0', 'psr-discovery/cakephp' => '2.x-dev']],
    ],
];
