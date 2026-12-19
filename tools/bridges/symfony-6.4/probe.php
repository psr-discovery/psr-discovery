<?php

declare(strict_types=1);

use Psr\Cache\CacheItemPoolInterface;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Internal\ExplainCommand;
use PsrDiscovery\Source;
use PsrDiscovery\Tests\Fixtures\SymfonyKernel;
use Symfony\Component\Console\Command\Command;

$source = realpath(__DIR__ . '/../../../packages/discovery/src');
$failures = [];
$foreign = 0;

$handler = static function (int $level, string $message, string $file, int $line) use ($source, &$failures, &$foreign): bool {
    $ours = is_string($source) && str_starts_with((string) realpath($file), $source);

    if (!$ours && in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
        ++$foreign;

        return true;
    }

    $failures[] = "{$message} in {$file}:{$line}";

    return true;
};

set_error_handler($handler);

require __DIR__ . '/vendor/autoload.php';

$kernel = new SymfonyKernel();
$kernel->boot();
set_error_handler($handler);
$services = $kernel->getContainer()->get('test.service_container');

foreach ([LoggerInterface::class => 'logger', CacheItemPoolInterface::class => 'cache.app', ClockInterface::class => 'clock', EventDispatcherInterface::class => 'event_dispatcher'] as $interface => $id) {
    if (Discover::get($interface) !== $services->get($id) || Discover::explain($interface)->source !== Source::Container) {
        $failures[] = "{$interface} did not come from the {$id} service.";
    }
}

if (class_exists(Command::class) || $services->has(ExplainCommand::class)) {
    $failures[] = 'This project is meant to boot the bundle without symfony/console, and without its command.';
}

if (Discover::container() !== $kernel->getContainer()) {
    $failures[] = 'The PSR-11 container is not the container of the kernel.';
}

if (Discover::explain(ClientInterface::class)->source !== Source::Provider) {
    $failures[] = 'The PSR-18 client was taken from Symfony, which has no PSR-17 factories for it.';
}

$kernel->remove();

if (Discover::explain(LoggerInterface::class)->source === Source::Container) {
    $failures[] = 'The container stayed attached after the kernel shut down.';
}

echo 'Symfony ', Symfony\Component\HttpKernel\Kernel::VERSION, ": {$foreign} deprecations raised outside discovery.", PHP_EOL;

foreach ($failures as $failure) {
    echo $failure, PHP_EOL;
}

exit($failures === [] ? 0 : 1);
