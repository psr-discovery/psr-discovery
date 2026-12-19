<?php

declare(strict_types=1);

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Logger\LoggerChannel;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use PsrDiscovery\Discover;
use PsrDiscovery\Drupal\Bootstrap;
use PsrDiscovery\Drupal\Internal\ConsoleServiceProvider;
use PsrDiscovery\Source;
use Symfony\Component\EventDispatcher\EventDispatcher;

afterEach(function (): void {
    Discover::reset();
    Drupal::unsetContainer();
});

function drupalContainer(array $services): ContainerBuilder
{
    $container = new ContainerBuilder();

    foreach ($services as $id => $service) {
        $container->set($id, $service);
    }

    Drupal::setContainer($container);

    return $container;
}

it('is a file Composer loads with the autoloader', function (): void {
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);
    $channel = new LoggerChannel('system');
    drupalContainer(['logger.channel.default' => $channel]);

    $configuration = $GLOBALS['conf'] ?? null;
    $GLOBALS['conf'] = null;

    require dirname(__DIR__) . '/' . $manifest['autoload']['files'][0];

    $providers = $GLOBALS['conf']['container_service_providers'] ?? null;
    $GLOBALS['conf'] = $configuration;

    expect($manifest['autoload']['files'])->toBe(['bootstrap.php'])
        ->and(Discover::logger())->toBe($channel)
        ->and($providers)->toBe([ConsoleServiceProvider::class => ConsoleServiceProvider::class])
        ->and($configuration['container_service_providers'][ConsoleServiceProvider::class] ?? null)->toBe(ConsoleServiceProvider::class);
});

it('gives the default logger channel as the PSR-3 logger', function (): void {
    $channel = new LoggerChannel('system');
    drupalContainer(['logger.channel.default' => $channel]);
    Bootstrap::attach();

    expect(Discover::logger())->toBe($channel)
        ->and(Discover::explain(LoggerInterface::class)->source)->toBe(Source::Container);
});

it('prefers the logger the site registers for the PSR-3 interface', function (): void {
    $logger = new NullLogger();
    drupalContainer(['logger.channel.default' => new LoggerChannel('system'), LoggerInterface::class => $logger]);
    Bootstrap::attach();

    expect(Discover::logger())->toBe($logger);
});

it('gives the logger of a site that has no default channel', function (): void {
    $logger = new NullLogger();
    drupalContainer([LoggerInterface::class => $logger]);
    Bootstrap::attach();

    expect(Discover::logger())->toBe($logger);
});

it('gives the Drupal container as the PSR-11 container', function (): void {
    $container = drupalContainer([]);
    Bootstrap::attach();

    expect(Discover::container())->toBe($container);
});

it('prefers the container the site registers for the PSR-11 interface', function (): void {
    $other = new ContainerBuilder();
    drupalContainer([ContainerInterface::class => $other]);
    Bootstrap::attach();

    expect(Discover::container())->toBe($other);
});

it('gives the services Drupal registers for PSR interfaces', function (): void {
    $dispatcher = new EventDispatcher();
    drupalContainer([EventDispatcherInterface::class => $dispatcher]);
    Bootstrap::attach();

    expect(Discover::eventDispatcher())->toBe($dispatcher)
        ->and(Discover::explain(EventDispatcherInterface::class)->source)->toBe(Source::Container);
});

it('follows the container Drupal holds after a rebuild', function (): void {
    drupalContainer(['logger.channel.default' => new LoggerChannel('system')]);
    Bootstrap::attach();
    $rebuilt = new LoggerChannel('system');
    drupalContainer(['logger.channel.default' => $rebuilt]);

    expect(Discover::logger())->toBe($rebuilt);
});

it('claims nothing before Drupal has a container', function (): void {
    Bootstrap::attach();

    expect(Discover::find(LoggerInterface::class))->toBeNull()
        ->and(Discover::find(ContainerInterface::class))->toBeNull();
});

it('claims no logger from a container without the default channel', function (): void {
    drupalContainer([]);
    Bootstrap::attach();

    expect(Discover::find(LoggerInterface::class))->toBeNull();
});
