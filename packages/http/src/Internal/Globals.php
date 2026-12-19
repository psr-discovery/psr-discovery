<?php

declare(strict_types=1);

namespace PsrDiscovery\Http\Internal;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriInterface;
use PsrDiscovery\Http\Client;

final readonly class Globals
{
    private const array CONTENT = ['CONTENT_TYPE', 'CONTENT_LENGTH', 'CONTENT_MD5'];

    private const array FORMS = ['application/x-www-form-urlencoded', 'multipart/form-data'];

    private const string HOST = '/^(\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9._-]+)(?::(\d+))?$/';

    private const string ORIGIN = '#^[^/:?]+://[^/?]*#';

    private const string PROTOCOL = '#^HTTP/(\d+(?:\.\d+)?)$#';

    public function __construct(private Client $factory) {}

    /**
     * @param array<array-key, mixed> $server
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $post
     * @param array<array-key, mixed> $cookies
     * @param array<array-key, mixed> $files
     */
    public function request(array $server, array $query, array $post, array $cookies, array $files): ServerRequestInterface
    {
        $method = self::string($server, 'REQUEST_METHOD') ?? 'GET';
        $request = $this->factory->createServerRequest($method, $this->uri($server), $server)
            ->withQueryParams($query)
            ->withCookieParams($cookies)
            ->withUploadedFiles($this->files($files))
            ->withBody($this->factory->createStreamFromFile('php://input'));

        if (1 === preg_match(self::PROTOCOL, self::string($server, 'SERVER_PROTOCOL') ?? '', $matches)) {
            $request = $request->withProtocolVersion($matches[1]);
        }

        foreach (self::headers($server) as [$name, $value]) {
            $request = $request->withHeader($name, $value);
        }

        $type = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'), 2)[0]));

        return 'POST' === $method && in_array($type, self::FORMS, true) ? $request->withParsedBody($post) : $request;
    }

    /**
     * @param array<array-key, mixed> $server
     */
    public function uri(array $server): UriInterface
    {
        $host = 'localhost';
        $port = self::port($server['SERVER_PORT'] ?? null);

        foreach (['HTTP_HOST', 'SERVER_NAME'] as $key) {
            if (1 === preg_match(self::HOST, self::string($server, $key) ?? '', $matches)) {
                $host = $matches[1];
                $port = isset($matches[2]) ? self::port($matches[2]) : $port;

                break;
            }
        }

        $target = explode('?', (string) preg_replace(self::ORIGIN, '', self::string($server, 'REQUEST_URI') ?? ''), 2);

        return $this->factory->createUri()
            ->withScheme('off' === strtolower(self::string($server, 'HTTPS') ?? 'off') ? 'http' : 'https')
            ->withHost($host)
            ->withPort($port)
            ->withPath($target[0])
            ->withQuery($target[1] ?? self::string($server, 'QUERY_STRING') ?? '');
    }

    /**
     * @param array<array-key, mixed> $files
     *
     * @return array<array-key, mixed>
     */
    private function files(array $files): array
    {
        $uploaded = [];

        foreach (array_keys($files) as $field) {
            $entry = $this->entry($files[$field]);

            if (null !== $entry) {
                $uploaded[$field] = $entry;
            }
        }

        return $uploaded;
    }

    /**
     * @return array<array-key, mixed>|UploadedFileInterface|null
     */
    private function entry(mixed $value): array|UploadedFileInterface|null
    {
        if (!is_array($value)) {
            return null;
        }

        return array_key_exists('tmp_name', $value)
            ? $this->file($value['tmp_name'], $value['size'] ?? null, $value['error'] ?? null, $value['name'] ?? null, $value['type'] ?? null)
            : $this->files($value);
    }

    /**
     * @return array<array-key, mixed>|UploadedFileInterface
     */
    private function file(mixed $path, mixed $size, mixed $error, mixed $name, mixed $type): array|UploadedFileInterface
    {
        if (is_array($path)) {
            $uploaded = [];

            foreach (array_keys($path) as $key) {
                $uploaded[$key] = $this->file($path[$key], self::at($size, $key), self::at($error, $key), self::at($name, $key), self::at($type, $key));
            }

            return $uploaded;
        }

        $error = is_int($error) ? $error : UPLOAD_ERR_OK;
        $stream = UPLOAD_ERR_OK === $error && is_string($path) && '' !== $path
            ? $this->factory->createStreamFromFile($path)
            : $this->factory->createStream();

        return $this->factory->createUploadedFile($stream, is_int($size) ? $size : null, $error, is_string($name) ? $name : null, is_string($type) ? $type : null);
    }

    /**
     * @param array<array-key, mixed> $server
     *
     * @return list<array{string, string}>
     */
    private static function headers(array $server): array
    {
        $headers = [];

        foreach (array_keys($server) as $key) {
            $value = self::text($server[$key]);

            if (!is_string($key) || null === $value) {
                continue;
            }

            if (str_starts_with($key, 'REDIRECT_')) {
                $key = substr($key, 9);

                if (array_key_exists($key, $server)) {
                    continue;
                }
            }

            $name = match (true) {
                str_starts_with($key, 'HTTP_') => substr($key, 5),
                in_array($key, self::CONTENT, true) => $key,
                default => '',
            };

            if ('' !== $name) {
                $headers[] = [ucwords(strtolower(strtr($name, '_', '-')), '-'), $value];
            }
        }

        return $headers;
    }

    private static function at(mixed $values, int|string $key): mixed
    {
        return is_array($values) ? $values[$key] ?? null : null;
    }

    private static function port(mixed $value): ?int
    {
        $port = match (true) {
            is_int($value) => $value,
            is_string($value) && 1 === preg_match('/^\d{1,5}$/', $value) => (int) $value,
            default => 0,
        };

        return $port >= 1 && $port <= 65535 ? $port : null;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function string(array $values, string $key): ?string
    {
        return self::text($values[$key] ?? null);
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && '' !== $value ? $value : null;
    }
}
