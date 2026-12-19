<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use PsrDiscovery\Discover;

return static function (array $context): void {
    Discover::attach(new class implements ContainerInterface {
        #[Override]
        public function get(string $id): object
        {
            return LoggerInterface::class === $id ? new NullLogger() : throw new class extends RuntimeException implements NotFoundExceptionInterface {};
        }

        #[Override]
        public function has(string $id): bool
        {
            return LoggerInterface::class === $id;
        }
    });
};
