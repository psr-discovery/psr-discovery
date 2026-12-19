<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use PsrDiscovery\Discover;

return static function (array $context): void {
    Discover::attach(new class implements ContainerInterface {
        #[Override]
        public function get(string $id): object
        {
            return new stdClass();
        }

        #[Override]
        public function has(string $id): bool
        {
            return LoggerInterface::class === $id ? throw new RuntimeException('The container is not ready.') : false;
        }
    });
};
