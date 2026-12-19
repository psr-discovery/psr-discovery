<?php

declare(strict_types=1);

return [
    'description' => 'Several implementations of every interface at once, to hold which of them wins.',
    'require' => [
        'guzzlehttp/guzzle' => '^7.0',
        'symfony/http-client' => '*',
        'kriswallsmith/buzz' => '^1.0',
        'nyholm/psr7' => '^1.0',
        'laminas/laminas-diactoros' => '*',
        'slim/psr7' => '^1.0',
        'illuminate/container' => '*',
        'league/container' => '*',
        'php-di/php-di' => '*',
        'symfony/event-dispatcher' => '*',
        'league/event' => '^3.0',
        'cache/array-adapter' => '*',
        'cache/void-adapter' => '*',
        'beste/in-memory-cache' => '^1.1',
        'colinodell/psr-testlogger' => '^1.0',
        'apix/log' => '^1.0',
        'monolog/monolog' => '*',
        'nesbot/carbon' => '*',
        'symfony/clock' => '*',
        'lcobucci/clock' => '*',
        'beste/clock' => '*',
    ],
    'expect' => [
        'cache' => 'Cache\Adapter\PHPArray\ArrayCachePool from cache/array-adapter',
        'clock' => 'Carbon\FactoryImmutable from nesbot/carbon',
        'httpClient' => 'GuzzleHttp\Client from guzzlehttp/guzzle',
        'httpFactories' => 'GuzzleHttp\Psr7\HttpFactory from guzzlehttp/psr7',
        'simpleCache' => 'Cache\Adapter\PHPArray\ArrayCachePool from cache/array-adapter',
    ],
];
