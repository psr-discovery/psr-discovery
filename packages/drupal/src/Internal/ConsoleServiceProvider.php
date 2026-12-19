<?php

declare(strict_types=1);

namespace PsrDiscovery\Drupal\Internal;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderInterface;
use Override;
use PsrDiscovery\Drupal\Drush\Commands\ExplainCommand;

final class ConsoleServiceProvider implements ServiceProviderInterface
{
    #[Override]
    public function register(ContainerBuilder $container): void
    {
        $container->register(ExplainCommand::class, ExplainCommand::class)->addTag('console.command');
    }
}
