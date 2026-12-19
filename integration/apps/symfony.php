<?php

declare(strict_types=1);

use PsrDiscovery\PsrDiscoveryBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Kernel;

final class IntegrationKernel extends Kernel
{
    public function __construct(private readonly string $project)
    {
        parent::__construct('prod', false);
    }

    #[Override]
    public function getProjectDir(): string
    {
        return $this->project;
    }

    #[Override]
    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new PsrDiscoveryBundle()];
    }

    #[Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'integration',
                'http_method_override' => false,
                'handle_all_throwables' => true,
                'php_errors' => ['log' => true],
            ]);
        });
    }
}

return static function (array $context): Kernel {
    new Filesystem()->remove("{$context['project']}/var/cache");
    $kernel = new IntegrationKernel($context['project']);
    $kernel->boot();

    return $kernel;
};
