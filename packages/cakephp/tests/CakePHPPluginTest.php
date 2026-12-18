<?php

declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Cache\Engine\ArrayEngine;
use Cake\Core\ContainerInterface;
use Cake\Core\PluginApplicationInterface;
use Cake\Log\Engine\ArrayLog;
use Cake\Log\Log;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use PsrDiscovery\CakePHP\CakeLogger;
use PsrDiscovery\CakePHP\CakePHPPlugin;
use PsrDiscovery\CakePHP\Tests\Fixtures\Application;
use PsrDiscovery\Discover;
use PsrDiscovery\Source;

afterEach(function (): void {
    Discover::reset();

    foreach (Log::configured() as $name) {
        Log::drop($name);
    }

    foreach (Cache::configured() as $name) {
        Cache::drop($name);
    }

    Cache::enable();
});

function bootCake(?Closure $services = null): Application
{
    $app = new Application(__DIR__ . '/Fixtures/config', $services);
    $app->bootstrap();
    $app->pluginBootstrap();

    return $app;
}

it('is the plugin class Cake loads for PsrDiscovery/CakePHP', function (): void {
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);

    expect($manifest['type'])->toBe('cakephp-plugin')
        ->and(bootCake()->getPlugins()->get('PsrDiscovery/CakePHP'))->toBeInstanceOf(CakePHPPlugin::class);
});

it('gives the services the Cake container binds', function (): void {
    Log::setConfig('default', ['className' => ArrayLog::class]);
    Cache::setConfig('default', ['className' => ArrayEngine::class]);
    $cache = new ArrayEngine();
    bootCake(function (ContainerInterface $container) use ($cache): void {
        $container->addShared(LoggerInterface::class, NullLogger::class);
        $container->addShared(CacheInterface::class, $cache);
    });

    expect(Discover::logger())->toBeInstanceOf(NullLogger::class)
        ->and(Discover::simpleCache())->toBe($cache)
        ->and(Discover::explain(LoggerInterface::class)->source)->toBe(Source::Container);
});

it('gives the Cake container as the PSR-11 container', function (): void {
    $app = bootCake();

    expect(Discover::container())->toBe($app->getContainer());
});

it('leaves the container unbuilt until discovery asks for it', function (): void {
    $built = false;
    bootCake(function () use (&$built): void {
        $built = true;
    });

    expect($built)->toBeFalse();

    Discover::find(LoggerInterface::class);

    expect($built)->toBeTrue();
});

it('logs through the loggers the application configured', function (): void {
    Log::setConfig('default', ['className' => ArrayLog::class]);
    bootCake();

    Discover::logger()->warning('Disk {disk} is full', ['disk' => 'tmp']);

    expect(Discover::logger())->toBeInstanceOf(CakeLogger::class)
        ->and(Discover::explain(LoggerInterface::class)->source)->toBe(Source::Container)
        ->and(Log::engine('default')->read())->toBe(['warning: Disk tmp is full']);
});

it('offers no logger while the application configured none', function (): void {
    bootCake();

    expect(Discover::find(LoggerInterface::class))->toBeNull();
});

it('rejects a level PSR-3 does not define', function (): void {
    new CakeLogger()->log('verbose', 'Hello');
})->throws(InvalidArgumentException::class, 'verbose');

it('gives the default cache as the PSR-16 cache', function (): void {
    Cache::setConfig('default', ['className' => ArrayEngine::class]);
    bootCake();

    expect(Discover::simpleCache())->toBe(Cache::pool('default'))
        ->and(Discover::explain(CacheInterface::class)->source)->toBe(Source::Container);
});

it('leaves the PSR-16 cache to the providers without a default cache', function (): void {
    Cache::setConfig('other', ['className' => ArrayEngine::class]);
    bootCake();

    expect(Discover::explain(CacheInterface::class)->source)->not->toBe(Source::Container);
});

it('leaves the PSR-16 cache to the providers while caching is disabled', function (): void {
    Cache::setConfig('default', ['className' => ArrayEngine::class]);
    Cache::disable();
    bootCake();

    expect(Discover::explain(CacheInterface::class)->source)->not->toBe(Source::Container);
});

it('works for an application without a container', function (): void {
    Log::setConfig('default', ['className' => ArrayLog::class]);
    new CakePHPPlugin()->bootstrap($this->createStub(PluginApplicationInterface::class));

    expect(Discover::logger())->toBeInstanceOf(CakeLogger::class);
});
