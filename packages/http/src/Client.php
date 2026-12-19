<?php

declare(strict_types=1);

namespace PsrDiscovery\Http;

use InvalidArgumentException;
use LogicException;
use Override;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Message\UriInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Discovery;
use PsrDiscovery\Http\Internal\Globals;
use WeakMap;

final readonly class Client implements ClientInterface, RequestFactoryInterface, ResponseFactoryInterface, ServerRequestFactoryInterface, StreamFactoryInterface, UploadedFileFactoryInterface, UriFactoryInterface
{
    /** @var WeakMap<Discovery, Discovery> */
    private WeakMap $detached;

    public function __construct(private ?Discovery $discovery = null)
    {
        $this->detached = new WeakMap();
    }

    #[Override]
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        return $this->resolve(ClientInterface::class)->sendRequest($request);
    }

    #[Override]
    public function createRequest(string $method, $uri): RequestInterface
    {
        return $this->resolve(RequestFactoryInterface::class)->createRequest($method, $uri);
    }

    #[Override]
    public function createResponse(int $code = 200, string $reasonPhrase = ''): ResponseInterface
    {
        return $this->resolve(ResponseFactoryInterface::class)->createResponse($code, $reasonPhrase);
    }

    /**
     * @param array<array-key, mixed> $serverParams
     */
    #[Override]
    public function createServerRequest(string $method, $uri, array $serverParams = []): ServerRequestInterface
    {
        return $this->resolve(ServerRequestFactoryInterface::class)->createServerRequest($method, $uri, $serverParams);
    }

    #[Override]
    public function createStream(string $content = ''): StreamInterface
    {
        return $this->resolve(StreamFactoryInterface::class)->createStream($content);
    }

    #[Override]
    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        return $this->resolve(StreamFactoryInterface::class)->createStreamFromFile($filename, $mode);
    }

    #[Override]
    public function createStreamFromResource($resource): StreamInterface
    {
        return $this->resolve(StreamFactoryInterface::class)->createStreamFromResource($resource);
    }

    #[Override]
    public function createUploadedFile(StreamInterface $stream, ?int $size = null, int $error = UPLOAD_ERR_OK, ?string $clientFilename = null, ?string $clientMediaType = null): UploadedFileInterface
    {
        return $this->resolve(UploadedFileFactoryInterface::class)->createUploadedFile($stream, $size, $error, $clientFilename, $clientMediaType);
    }

    #[Override]
    public function createUri(string $uri = ''): UriInterface
    {
        return $this->resolve(UriFactoryInterface::class)->createUri($uri);
    }

    /**
     * @param array<array-key, mixed>|null $server
     * @param array<array-key, mixed>|null $get
     * @param array<array-key, mixed>|null $post
     * @param array<array-key, mixed>|null $cookie
     * @param array<array-key, mixed>|null $files
     */
    public function createServerRequestFromGlobals(?array $server = null, ?array $get = null, ?array $post = null, ?array $cookie = null, ?array $files = null): ServerRequestInterface
    {
        return new Globals($this)->request($server ?? $_SERVER, $get ?? $_GET, $post ?? $_POST, $cookie ?? $_COOKIE, $files ?? $_FILES);
    }

    /**
     * @param array<array-key, mixed>|null $server
     */
    public function createUriFromGlobals(?array $server = null): UriInterface
    {
        return new Globals($this)->uri($server ?? $_SERVER);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function request(string $method, string|UriInterface $uri, array $headers = [], string|StreamInterface|null $body = null, mixed $json = null): ResponseInterface
    {
        if (null !== $body && null !== $json) {
            throw new InvalidArgumentException('A request takes a body or JSON, not both.');
        }

        $request = $this->createRequest($method, $uri);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if (null !== $json) {
            $body = json_encode($json, JSON_THROW_ON_ERROR);

            if (!$request->hasHeader('Content-Type')) {
                $request = $request->withHeader('Content-Type', 'application/json');
            }
        }

        if (null !== $body) {
            $request = $request->withBody($body instanceof StreamInterface ? $body : $this->createStream($body));
        }

        return $this->sendRequest($request);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function get(string|UriInterface $uri, array $headers = []): ResponseInterface
    {
        return $this->request('GET', $uri, $headers);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function head(string|UriInterface $uri, array $headers = []): ResponseInterface
    {
        return $this->request('HEAD', $uri, $headers);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function options(string|UriInterface $uri, array $headers = []): ResponseInterface
    {
        return $this->request('OPTIONS', $uri, $headers);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function post(string|UriInterface $uri, array $headers = [], string|StreamInterface|null $body = null, mixed $json = null): ResponseInterface
    {
        return $this->request('POST', $uri, $headers, $body, $json);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function put(string|UriInterface $uri, array $headers = [], string|StreamInterface|null $body = null, mixed $json = null): ResponseInterface
    {
        return $this->request('PUT', $uri, $headers, $body, $json);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function patch(string|UriInterface $uri, array $headers = [], string|StreamInterface|null $body = null, mixed $json = null): ResponseInterface
    {
        return $this->request('PATCH', $uri, $headers, $body, $json);
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public function delete(string|UriInterface $uri, array $headers = [], string|StreamInterface|null $body = null, mixed $json = null): ResponseInterface
    {
        return $this->request('DELETE', $uri, $headers, $body, $json);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function resolve(string $id): object
    {
        $discovery = $this->discovery ?? Discover::discovery();
        $instance = $discovery->get($id);

        if ($instance instanceof self) {
            $instance = ($this->detached[$discovery] ??= $discovery->withoutContainer())->get($id);
        }

        return $instance instanceof self
            ? throw new LogicException(self::class . " is bound as {$id} and would call itself. Bind the implementation it should use.")
            : $instance;
    }
}
