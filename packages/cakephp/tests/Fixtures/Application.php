<?php

declare(strict_types=1);

namespace PsrDiscovery\CakePHP\Tests\Fixtures;

use Cake\Console\CommandCollection;
use Cake\Core\ContainerInterface;
use Cake\Http\BaseApplication;
use Cake\Http\MiddlewareQueue;
use Closure;
use Override;

final class Application extends BaseApplication
{
    public function __construct(string $configDir, private readonly ?Closure $register = null)
    {
        parent::__construct($configDir);
    }

    #[Override]
    public function console(CommandCollection $commands): CommandCollection
    {
        return $commands;
    }

    #[Override]
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        return $middlewareQueue;
    }

    #[Override]
    public function services(ContainerInterface $container): void
    {
        if ($this->register instanceof Closure) {
            ($this->register)($container);
        }
    }
}
