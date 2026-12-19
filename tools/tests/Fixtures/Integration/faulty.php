<?php

declare(strict_types=1);

use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use PsrDiscovery\Discover;

final class IntegrationStoppedClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2001-02-03T04:05:06+00:00');
    }
}

final class IntegrationFullLogger extends AbstractLogger
{
    #[Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        throw new RuntimeException('The log is full.');
    }
}

final class IntegrationFirstDispatcher implements EventDispatcherInterface
{
    #[Override]
    public function dispatch(object $event): object
    {
        return $event;
    }
}

final class IntegrationLaterDispatcher implements EventDispatcherInterface
{
    #[Override]
    public function dispatch(object $event): object
    {
        return new stdClass();
    }
}

return static function (array $context): void {
    Discover::attach(new class implements ContainerInterface {
        private int $dispatchers = 0;

        #[Override]
        public function get(string $id): object
        {
            return match ($id) {
                ClockInterface::class => new IntegrationStoppedClock(),
                EventDispatcherInterface::class => 0 === $this->dispatchers++ ? new IntegrationFirstDispatcher() : new IntegrationLaterDispatcher(),
                LoggerInterface::class => new IntegrationFullLogger(),
                default => throw new class extends RuntimeException implements NotFoundExceptionInterface {},
            };
        }

        #[Override]
        public function has(string $id): bool
        {
            return in_array($id, [ClockInterface::class, EventDispatcherInterface::class, LoggerInterface::class], true);
        }
    });
};
