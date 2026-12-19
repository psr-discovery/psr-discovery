<?php

declare(strict_types=1);

use Cake\Console\CommandRunner;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOutput;
use Cake\Console\TestSuite\StubConsoleOutput;
use Cake\Core\ContainerInterface;
use Cake\Log\Engine\ArrayLog;
use Cake\Log\Log;
use Cake\Routing\Router;
use Psr\Cache\CacheItemPoolInterface;
use PsrDiscovery\CakePHP\CakeLogger;
use PsrDiscovery\CakePHP\Command\ExplainCommand;
use PsrDiscovery\CakePHP\Tests\Fixtures\Application;
use PsrDiscovery\Discover;
use PsrDiscovery\Report;

afterEach(function (): void {
    Discover::reset();

    foreach (Log::configured() as $name) {
        Log::drop($name);
    }
});

/**
 * @return array{int, string, string}
 */
function runCake(array $arguments, ?Closure $services = null): array
{
    Router::reload();
    $out = new StubConsoleOutput();
    $err = new StubConsoleOutput();
    $code = new CommandRunner(new Application(__DIR__ . '/Fixtures/config', $services), 'cake')->run(['cake', ...$arguments], new ConsoleIo($out, $err));

    return [$code, $out->output(), $err->output()];
}

it('explains what the application gets, from the Cake console', function (): void {
    Log::setConfig('default', ['className' => ArrayLog::class]);

    [$code, $output, $errors] = runCake(['psr-discovery', 'explain', 'logger']);

    expect($code)->toBe(0)
        ->and($output)->toBe('logger  ' . CakeLogger::class . "  the container\n\nEach line is what Discover returns in this process. The instances were built to name them.")
        ->and($errors)->toBe('');
});

it('prints every shortcut as JSON, and what was tried when asked to', function (): void {
    [$code, $json] = runCake(['psr-discovery', 'explain', '--json']);
    [, $verbose] = runCake(['psr-discovery', 'explain', 'container', '-v']);

    expect($code)->toBe(0)
        ->and(array_column(json_decode($json, true), 'shortcut'))->toBe(array_keys(Report::SHORTCUTS))
        ->and($verbose)->toContain("\n    - container: selected\n");
});

it('exits with 1 when nothing is discovered for the name, and with 2 for a name it does not know', function (): void {
    [$missing, $output] = runCake(['psr-discovery', 'explain', 'eventDispatcher']);
    [$unknown, $nothing, $errors] = runCake(['psr-discovery', 'explain', 'mailer']);

    expect($missing)->toBe(1)
        ->and($output)->toStartWith('eventDispatcher  not discovered: ')
        ->and($unknown)->toBe(2)
        ->and($nothing)->toBe('')
        ->and($errors)->toStartWith('"mailer" is not a shortcut, an interface or a class.');
});

it('prints what a container throws as it is, without reading it as markup', function (): void {
    Router::reload();
    $stream = tmpfile();
    $application = new Application(__DIR__ . '/Fixtures/config', function (ContainerInterface $container): void {
        $container->add(CacheItemPoolInterface::class, static fn(): never => throw new RuntimeException('The <info>pool</info> is <b>closed</b>.'));
    });

    $code = new CommandRunner($application, 'cake')->run(['cake', 'psr-discovery', 'explain', 'cache'], new ConsoleIo(new ConsoleOutput($stream), new StubConsoleOutput()));
    rewind($stream);

    expect($code)->toBe(1)
        ->and(stream_get_contents($stream))->toStartWith('cache  failed: RuntimeException: The <info>pool</info> is <b>closed</b>.');
});

it('is in a namespace the Cake console lists commands from, and its help names the command as it is typed', function (): void {
    [$code, $help] = runCake(['psr-discovery', 'explain', '--help']);

    expect(ExplainCommand::class)->toMatch('/^(.+)\\\\Command\\\\/')
        ->and($code)->toBe(0)
        ->and($help)->toContain('Show what PSR Discovery returns in this application')
        ->and($help)->toContain('cake psr-discovery explain [')
        ->and($help)->toContain('--json');
});
