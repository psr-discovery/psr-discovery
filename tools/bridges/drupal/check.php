<?php

declare(strict_types=1);

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Report;
use PsrDiscovery\Source;

$sources = array_map(realpath(...), [__DIR__ . '/../../../packages/discovery/src', __DIR__ . '/../../../packages/drupal']);
$failures = [];

$previous = set_error_handler(static function (int $level, string $message, string $file, int $line) use ($sources, &$failures, &$previous): bool {
    if (array_any($sources, static fn(string|false $source): bool => is_string($source) && str_starts_with((string) realpath($file), $source))) {
        $failures[] = "{$message} in {$file}:{$line}";

        return true;
    }

    return is_callable($previous) && false !== $previous($level, $message, $file, $line);
});

foreach ([LoggerInterface::class => 'logger.channel.default', ClientInterface::class => 'http_client', EventDispatcherInterface::class => 'event_dispatcher'] as $interface => $id) {
    if (Discover::get($interface) !== Drupal::service($id) || Discover::explain($interface)->source !== Source::Container) {
        $failures[] = "{$interface} did not come from the {$id} service.";
    }
}

if (Discover::container() !== Drupal::getContainer()) {
    $failures[] = 'The PSR-11 container is not the Drupal container.';
}

Discover::logger()->warning('psr-discovery smoke @marker', ['@marker' => 'check']);

if (1 !== (int) Drupal::database()->select('watchdog', 'w')->condition('w.message', 'psr-discovery smoke @marker')->countQuery()->execute()?->fetchField()) {
    $failures[] = 'The discovered logger did not write to the Drupal log.';
}

file_put_contents((string) getenv('PSR_DISCOVERY_FOUND'), json_encode(array_map(static function (string $interface): ?string {
    $instance = Discover::find($interface);

    return null === $instance ? null : $instance::class;
}, Report::SHORTCUTS)));

echo 'Drupal ', Drupal::VERSION, $failures === [] ? ': libraries discover the site\'s services.' : ':', PHP_EOL;

if ($failures !== []) {
    throw new RuntimeException(implode(PHP_EOL, $failures));
}
