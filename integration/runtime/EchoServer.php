<?php

declare(strict_types=1);

namespace PsrDiscovery\Integration\Runtime;

use RuntimeException;

final class EchoServer
{
    public readonly string $url;

    private mixed $process;

    public function __construct(string $router)
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $code, $message);

        if (false === $socket) {
            throw new RuntimeException("Could not reserve a port for the local HTTP server: {$message}.");
        }

        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $null = 'Windows' === PHP_OS_FAMILY ? 'NUL' : '/dev/null';
        $this->process = proc_open([PHP_BINARY, '-S', $address, $router], [['file', $null, 'r'], ['file', $null, 'a'], ['file', $null, 'a']], $pipes);
        $this->url = 'http://' . $address;
        $deadline = microtime(true) + 10;

        while (microtime(true) < $deadline) {
            $connection = @stream_socket_client('tcp://' . $address, $code, $message, 0.2);

            if (false !== $connection) {
                fclose($connection);

                return;
            }

            usleep(20_000);
        }

        $this->stop();

        throw new RuntimeException("The local HTTP server did not start on {$address}.");
    }

    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }
    }
}
