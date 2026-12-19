<?php

declare(strict_types=1);

namespace PsrDiscovery\Drupal;

use Drupal;
use Drupal\Core\DependencyInjection\Container;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Drupal\Internal\ConsoleServiceProvider;
use PsrDiscovery\Host;

final class Bootstrap
{
    private const string LOGGER = 'logger.channel.default';

    public static function attach(): void
    {
        Discover::attach(
            Host::of(self::container(...))
                ->with(ContainerInterface::class, static fn(ContainerInterface $container): mixed => $container->has(ContainerInterface::class) ? $container->get(ContainerInterface::class) : $container)
                ->withCondition(ContainerInterface::class, static fn(): bool => Drupal::hasContainer())
                ->with(LoggerInterface::class, static fn(ContainerInterface $container): mixed => $container->get($container->has(LoggerInterface::class) ? LoggerInterface::class : self::LOGGER))
                ->withCondition(LoggerInterface::class, static fn(ContainerInterface $container): bool => $container->has(LoggerInterface::class) || $container->has(self::LOGGER)),
        );
    }

    public static function commands(): void
    {
        $GLOBALS['conf'] = self::providers($GLOBALS['conf'] ?? null);
    }

    private static function container(): ContainerInterface
    {
        $container = Drupal::hasContainer() ? Drupal::getContainer() : null;

        return $container instanceof ContainerInterface ? $container : new Container();
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function providers(mixed $configuration): array
    {
        $configuration = is_array($configuration) ? $configuration : [];
        $configuration['container_service_providers'] = self::provider($configuration['container_service_providers'] ?? null);

        return $configuration;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function provider(mixed $providers): array
    {
        return [...(is_array($providers) ? $providers : []), ConsoleServiceProvider::class => ConsoleServiceProvider::class];
    }
}
