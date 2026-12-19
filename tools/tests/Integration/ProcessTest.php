<?php

declare(strict_types=1);

use PsrDiscovery\Tools\Integration\Process;

it('returns the exit code and what the command printed to either stream', function (): void {
    expect(Process::run([PHP_BINARY, '-r', 'fwrite(STDOUT, "out "); fwrite(STDERR, "err\n"); exit(3);'], sys_get_temp_dir()))->toBe([3, 'out err']);
});

it('runs the command in the directory, with the extra environment and no input', function (): void {
    $script = 'echo getcwd(), "|", getenv("PSR_DISCOVERY_TESTING"), "|", false === getenv("PATH") ? "no path" : "path", "|", false === fgets(STDIN) ? "closed" : "open";';

    expect(Process::run([PHP_BINARY, '-r', $script], sys_get_temp_dir(), ['PSR_DISCOVERY_TESTING' => '1']))->toBe([0, realpath(sys_get_temp_dir()) . '|1|path|closed']);
});

it('stops a command that runs longer than it may', function (): void {
    $started = microtime(true);
    $result = Process::run([PHP_BINARY, '-r', 'echo "started"; sleep(30);'], sys_get_temp_dir(), [], 1);

    expect($result)->toBe([124, "started\nStopped after 1 seconds."])
        ->and(microtime(true) - $started)->toBeLessThan(10.0);
});

it('reports a command that cannot be started', function (): void {
    expect(Process::run(['/nonexistent/psr-discovery'], sys_get_temp_dir()))->toBe([127, 'Could not start /nonexistent/psr-discovery.']);
});
