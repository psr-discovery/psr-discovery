<?php

declare(strict_types=1);

use League\Container\Container;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use PsrDiscovery\Discover;
use PsrDiscovery\Host;

return static function (): Container {
    $container = new Container();
    $container->add(LoggerInterface::class, NullLogger::class);

    Discover::attach(Host::of($container)->with(ContainerInterface::class, static fn(ContainerInterface $container): ContainerInterface => $container));

    return $container;
};
