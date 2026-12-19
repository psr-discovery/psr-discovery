<?php

declare(strict_types=1);

namespace PsrDiscovery\CakePHP;

use Cake\Cache\Cache;
use Cake\Console\CommandCollection;
use Cake\Core\BasePlugin;
use Cake\Core\Container;
use Cake\Core\ContainerApplicationInterface;
use Cake\Core\PluginApplicationInterface;
use Cake\Log\Log;
use Closure;
use Override;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use PsrDiscovery\CakePHP\Command\ExplainCommand;
use PsrDiscovery\Discover;
use PsrDiscovery\Host;

final class CakePHPPlugin extends BasePlugin
{
    #[Override]
    protected bool $middlewareEnabled = false;

    #[Override]
    protected bool $servicesEnabled = false;

    #[Override]
    protected bool $routesEnabled = false;

    #[Override]
    public function console(CommandCollection $commands): CommandCollection
    {
        $commands->add(ExplainCommand::defaultName(), ExplainCommand::class);

        return $commands;
    }

    #[Override]
    public function bootstrap(PluginApplicationInterface $app): void
    {
        $host = Host::of($app instanceof ContainerApplicationInterface ? static fn(): ContainerInterface => $app->getContainer() : new Container());
        $host = self::fallback($host, ContainerInterface::class, static fn(ContainerInterface $container): ContainerInterface => $container, static fn(): bool => true);
        $host = self::fallback($host, LoggerInterface::class, static fn(): CakeLogger => new CakeLogger(), static fn(): bool => [] !== Log::configured());
        $host = self::fallback($host, CacheInterface::class, static fn(): CacheInterface => Cache::pool('default'), static fn(): bool => Cache::enabled() && in_array('default', Cache::configured(), true));

        Discover::attach($host);
    }

    /**
     * @param Closure(ContainerInterface): object $build
     * @param Closure(): bool $available
     */
    private static function fallback(Host $host, string $id, Closure $build, Closure $available): Host
    {
        return $host
            ->with($id, static fn(ContainerInterface $container): mixed => $container->has($id) ? $container->get($id) : $build($container))
            ->withCondition($id, static fn(ContainerInterface $container): bool => $container->has($id) || $available());
    }
}
