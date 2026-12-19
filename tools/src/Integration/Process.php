<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

final class Process
{
    /**
     * @param list<string> $command
     * @param array<string, string> $environment
     *
     * @return array{int, string}
     */
    public static function run(array $command, string $directory, array $environment = [], int $timeout = 1800): array
    {
        $log = (string) tempnam(sys_get_temp_dir(), 'psr');
        $null = 'Windows' === PHP_OS_FAMILY ? 'NUL' : '/dev/null';
        set_error_handler(static fn(): bool => true);

        try {
            $process = proc_open($command, [['file', $null, 'r'], ['file', $log, 'a'], ['file', $log, 'a']], $pipes, $directory, [...getenv(), ...$environment]);
        } finally {
            restore_error_handler();
        }

        if (!is_resource($process)) {
            unlink($log);

            return [127, "Could not start {$command[0]}."];
        }

        $deadline = microtime(true) + (float) $timeout;
        $status = proc_get_status($process);

        while ($status['running'] && microtime(true) < $deadline) {
            usleep(20_000);
            $status = proc_get_status($process);
        }

        if ($status['running']) {
            proc_terminate($process);
        }

        proc_close($process);
        $output = trim((string) file_get_contents($log)) . ($status['running'] ? "\nStopped after {$timeout} seconds." : '');
        unlink($log);

        return [$status['running'] ? 124 : $status['exitcode'], $output];
    }
}
