<?php

declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Cache\Engine\ArrayEngine;
use Cake\Core\Configure;
use Cake\Http\BaseApplication;
use Cake\Http\MiddlewareQueue;
use Cake\Log\Engine\ArrayLog;
use Cake\Log\Log;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use PsrDiscovery\CakePHP\CakeLogger;
use PsrDiscovery\CakePHP\CakePHPPlugin;
use PsrDiscovery\Discover;
use PsrDiscovery\Source;

$sources = array_map(realpath(...), [__DIR__ . '/../../../packages/discovery/src', __DIR__ . '/../../../packages/cakephp/src']);
$failures = [];
$foreign = 0;

set_error_handler(static function (int $level, string $message, string $file, int $line) use ($sources, &$failures, &$foreign): bool {
    $ours = array_any($sources, static fn(string|false $source): bool => is_string($source) && str_starts_with((string) realpath($file), $source));

    if (!$ours && in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
        ++$foreign;

        return true;
    }

    $failures[] = "{$message} in {$file}:{$line}";

    return true;
});

require __DIR__ . '/vendor/autoload.php';

Log::setConfig('default', ['className' => ArrayLog::class]);
Cache::setConfig('default', ['className' => ArrayEngine::class]);

$app = new class (__DIR__ . '/config') extends BaseApplication {
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        return $middlewareQueue;
    }
};

$app->bootstrap();
$app->pluginBootstrap();

if (!$app->getPlugins()->get('PsrDiscovery/CakePHP') instanceof CakePHPPlugin) {
    $failures[] = 'config/plugins.php did not load PsrDiscovery\CakePHP\CakePHPPlugin.';
}

Discover::logger()->warning('Disk {disk} is full', ['disk' => 'tmp']);

if (!Discover::logger() instanceof CakeLogger || Discover::explain(LoggerInterface::class)->source !== Source::Container || Log::engine('default')?->read() !== ['warning: Disk tmp is full']) {
    $failures[] = 'The logger did not write to the configured Cake log.';
}

if (Discover::simpleCache() !== Cache::pool('default') || Discover::explain(CacheInterface::class)->source !== Source::Container) {
    $failures[] = 'The PSR-16 cache is not the default Cake cache.';
}

if (Discover::container() !== $app->getContainer()) {
    $failures[] = 'The PSR-11 container is not the application container.';
}

echo 'CakePHP ', Configure::version(), ": {$foreign} deprecations raised outside discovery.", PHP_EOL;

foreach ($failures as $failure) {
    echo $failure, PHP_EOL;
}

exit($failures === [] ? 0 : 1);
