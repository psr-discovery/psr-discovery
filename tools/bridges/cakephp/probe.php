<?php

declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Cache\Engine\ArrayEngine;
use Cake\Console\CommandCollection;
use Cake\Console\CommandRunner;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOutput;
use Cake\Core\Configure;
use Cake\Http\BaseApplication;
use Cake\Http\MiddlewareQueue;
use Cake\Log\Engine\ArrayLog;
use Cake\Log\Log;
use Cake\Routing\Router;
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

$application = static fn(): BaseApplication => new class (__DIR__ . '/config') extends BaseApplication {
    public function console(CommandCollection $commands): CommandCollection
    {
        return $commands;
    }

    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        return $middlewareQueue;
    }
};

$app = $application();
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

Router::reload();
$printed = tmpfile();
$code = new CommandRunner($application(), 'cake')->run(['cake', 'psr-discovery', 'explain', 'logger', '--json'], new ConsoleIo(new ConsoleOutput($printed), new ConsoleOutput(tmpfile())));
rewind($printed);
$rows = json_decode((string) stream_get_contents($printed), true);

if (0 !== $code || CakeLogger::class !== ($rows[0]['class'] ?? null) || 'the container' !== ($rows[0]['origin'] ?? null)) {
    $failures[] = "bin/cake psr-discovery explain did not explain the logger of the application: it exited with {$code} and printed " . json_encode($rows) . '.';
}

$listed = tmpfile();
new CommandRunner($application(), 'cake')->run(['cake', '--help'], new ConsoleIo(new ConsoleOutput($listed), new ConsoleOutput(tmpfile())));
rewind($listed);

if (!str_contains((string) stream_get_contents($listed), 'psr-discovery explain')) {
    $failures[] = 'bin/cake does not list psr-discovery explain.';
}

echo 'CakePHP ', Configure::version(), ": {$foreign} deprecations raised outside discovery.", PHP_EOL;

foreach ($failures as $failure) {
    echo $failure, PHP_EOL;
}

exit($failures === [] ? 0 : 1);
