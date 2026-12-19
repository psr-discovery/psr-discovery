<?php

declare(strict_types=1);

use Psr\Http\Message\StreamFactoryInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Http\Client;
use PsrDiscovery\Http\Tests\Fixtures\RecordingStreamFactory;

afterEach(function (): void {
    Discover::reset();
});

describe('createUriFromGlobals', function (): void {
    it('builds the URI from the host header and the request URI', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => 'example.com', 'SERVER_PORT' => '80', 'REQUEST_URI' => '/orders/1?page=2', 'QUERY_STRING' => 'page=2']);

        expect((string) $uri)->toBe('http://example.com/orders/1?page=2');
    });

    it('reads the scheme from the HTTPS parameter', function (array $server, string $scheme): void {
        expect(new Client()->createUriFromGlobals(['HTTP_HOST' => 'example.com', ...$server])->getScheme())->toBe($scheme);
    })->with([
        'on' => [['HTTPS' => 'on'], 'https'],
        '1' => [['HTTPS' => '1'], 'https'],
        'off' => [['HTTPS' => 'off'], 'http'],
        'OFF' => [['HTTPS' => 'OFF'], 'http'],
        'empty' => [['HTTPS' => ''], 'http'],
        'absent' => [[], 'http'],
    ]);

    it('prefers the host header over the server name', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => 'shop.example.com', 'SERVER_NAME' => 'example.com']);

        expect($uri->getHost())->toBe('shop.example.com');
    });

    it('does not trust a forwarded scheme or host', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => 'example.com', 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_HOST' => 'attacker.test']);

        expect((string) $uri)->toBe('http://example.com');
    });

    it('keeps the port the host header names over the server port', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => 'example.com:8080', 'SERVER_PORT' => '80']);

        expect($uri->getHost())->toBe('example.com')
            ->and($uri->getPort())->toBe(8080);
    });

    it('takes the port from the server when the host header names none', function (mixed $port): void {
        $uri = new Client()->createUriFromGlobals(['HTTPS' => 'on', 'HTTP_HOST' => 'example.com', 'SERVER_PORT' => $port]);

        expect((string) $uri)->toBe('https://example.com:8443');
    })->with(['a string' => ['8443'], 'an integer' => [8443]]);

    it('ignores a port that is not a port', function (array $server): void {
        expect(new Client()->createUriFromGlobals($server)->getPort())->toBeNull();
    })->with([
        'in the host header' => [['HTTP_HOST' => 'example.com:99999']],
        'zero in the host header' => [['HTTP_HOST' => 'example.com:0']],
        'from the server' => [['HTTP_HOST' => 'example.com', 'SERVER_PORT' => '70000']],
        'not a number' => [['HTTP_HOST' => 'example.com', 'SERVER_PORT' => 'http']],
        'a number followed by text' => [['HTTP_HOST' => 'example.com', 'SERVER_PORT' => '8443abc']],
    ]);

    it('reads an IPv6 host and its port', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => '[::1]:8080']);

        expect($uri->getHost())->toBe('[::1]')
            ->and($uri->getPort())->toBe(8080);
    });

    it('falls back to the server name when the host header is missing or is not a host', function (array $server): void {
        expect(new Client()->createUriFromGlobals(['SERVER_NAME' => 'internal.test', ...$server])->getHost())->toBe('internal.test');
    })->with([
        'missing' => [[]],
        'empty' => [['HTTP_HOST' => '']],
        'with a space' => [['HTTP_HOST' => 'exam ple.com']],
        'with a path' => [['HTTP_HOST' => 'example.com/admin']],
        'with user information' => [['HTTP_HOST' => 'user@example.com']],
        'not a string' => [['HTTP_HOST' => ['example.com']]],
    ]);

    it('falls back to localhost when nothing names a host', function (): void {
        expect((string) new Client()->createUriFromGlobals(['REQUEST_URI' => '/orders']))->toBe('http://localhost/orders');
    });

    it('reads the query string when the request URI has none', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => 'example.com', 'REQUEST_URI' => '/orders', 'QUERY_STRING' => 'page=2']);

        expect((string) $uri)->toBe('http://example.com/orders?page=2');
    });

    it('prefers the query of the request URI over the query string', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => 'example.com', 'REQUEST_URI' => '/orders?page=2', 'QUERY_STRING' => 'rewritten=1']);

        expect($uri->getQuery())->toBe('page=2');
    });

    it('takes only the path and the query from an absolute request URI', function (): void {
        $uri = new Client()->createUriFromGlobals(['HTTP_HOST' => 'example.com', 'REQUEST_URI' => 'http://proxy.test:3128/orders?page=2']);

        expect((string) $uri)->toBe('http://example.com/orders?page=2');
    });

    it('reads $_SERVER when it is given nothing', function (): void {
        $original = $_SERVER;
        $_SERVER = ['HTTP_HOST' => 'example.com', 'REQUEST_URI' => '/from-globals'];

        try {
            expect((string) new Client()->createUriFromGlobals())->toBe('http://example.com/from-globals');
        } finally {
            $_SERVER = $original;
        }
    });
});

describe('createServerRequestFromGlobals', function (): void {
    it('builds the request from the method, the URI and the server parameters', function (): void {
        $server = ['REQUEST_METHOD' => 'PUT', 'HTTP_HOST' => 'example.com', 'REQUEST_URI' => '/orders/1?notify=1'];

        $request = new Client()->createServerRequestFromGlobals($server, [], [], [], []);

        expect($request->getMethod())->toBe('PUT')
            ->and((string) $request->getUri())->toBe('http://example.com/orders/1?notify=1')
            ->and($request->getServerParams())->toBe($server);
    });

    it('is a GET request when the server names no method', function (): void {
        expect(new Client()->createServerRequestFromGlobals(['HTTP_HOST' => 'example.com'], [], [], [], [])->getMethod())->toBe('GET');
    });

    it('reads the protocol version', function (array $server, string $version): void {
        expect(new Client()->createServerRequestFromGlobals($server, [], [], [], [])->getProtocolVersion())->toBe($version);
    })->with([
        'HTTP/1.0' => [['SERVER_PROTOCOL' => 'HTTP/1.0'], '1.0'],
        'HTTP/2.0' => [['SERVER_PROTOCOL' => 'HTTP/2.0'], '2.0'],
        'HTTP/3' => [['SERVER_PROTOCOL' => 'HTTP/3'], '3'],
        'not HTTP' => [['SERVER_PROTOCOL' => 'INCLUDED'], '1.1'],
        'absent' => [[], '1.1'],
    ]);

    it('turns the HTTP and content parameters into headers', function (): void {
        $request = new Client()->createServerRequestFromGlobals([
            'HTTP_HOST' => 'example.com',
            'HTTP_ACCEPT_LANGUAGE' => 'en-GB',
            'HTTP_X_REQUEST_ID' => 'abc',
            'CONTENT_TYPE' => 'application/json',
            'CONTENT_LENGTH' => '2',
            'CONTENT_MD5' => 'Q2hlY2s=',
            'REMOTE_ADDR' => '192.0.2.1',
            'HTTP_EMPTY' => '',
            'HTTP_' => 'nameless',
            'HTTP_NOT_A_STRING' => ['a'],
        ], [], [], [], []);

        expect($request->getHeaders())->toEqual([
            'Host' => ['example.com'],
            'Accept-Language' => ['en-GB'],
            'X-Request-Id' => ['abc'],
            'Content-Type' => ['application/json'],
            'Content-Length' => ['2'],
            'Content-Md5' => ['Q2hlY2s='],
        ]);
    });

    it('keeps a header whose name is a number', function (): void {
        $request = new Client()->createServerRequestFromGlobals(['HTTP_123' => 'abc'], [], [], [], []);

        expect($request->getHeaderLine('123'))->toBe('abc');
    });

    it('reads a header the web server moved behind a redirect prefix', function (): void {
        $request = new Client()->createServerRequestFromGlobals(['REDIRECT_HTTP_AUTHORIZATION' => 'Bearer abc'], [], [], [], []);

        expect($request->getHeaderLine('Authorization'))->toBe('Bearer abc');
    });

    it('prefers the header itself over its redirect copy', function (): void {
        $request = new Client()->createServerRequestFromGlobals(['HTTP_AUTHORIZATION' => 'Bearer current', 'REDIRECT_HTTP_AUTHORIZATION' => 'Bearer stale'], [], [], [], []);

        expect($request->getHeader('Authorization'))->toBe(['Bearer current']);
    });

    it('carries the query and the cookies', function (): void {
        $request = new Client()->createServerRequestFromGlobals([], ['page' => '2'], [], ['session' => 'abc'], []);

        expect($request->getQueryParams())->toBe(['page' => '2'])
            ->and($request->getCookieParams())->toBe(['session' => 'abc']);
    });

    it('takes the parsed body only from a posted form', function (array $server, ?array $parsed): void {
        expect(new Client()->createServerRequestFromGlobals($server, [], ['name' => 'Ada'], [], [])->getParsedBody())->toBe($parsed);
    })->with([
        'a URL-encoded form' => [['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded'], ['name' => 'Ada']],
        'a form with a charset' => [['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'Application/X-WWW-Form-Urlencoded; charset=UTF-8'], ['name' => 'Ada']],
        'a multipart form' => [['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'multipart/form-data; boundary=x'], ['name' => 'Ada']],
        'posted JSON' => [['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/json'], null],
        'a post without a content type' => [['REQUEST_METHOD' => 'POST'], null],
        'a form sent with PUT' => [['REQUEST_METHOD' => 'PUT', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded'], null],
    ]);

    it('reads the body from the input stream', function (): void {
        $streams = new RecordingStreamFactory();
        Discover::fake(StreamFactoryInterface::class, $streams);

        $request = new Client()->createServerRequestFromGlobals([], [], [], [], []);

        expect($streams->opened)->toBe([['php://input', 'r']])
            ->and($request->getBody())->toBe($streams->streams[0]);
    });

    it('turns an uploaded file into an object', function (): void {
        $path = (string) tempnam(sys_get_temp_dir(), 'psr');
        file_put_contents($path, 'abc');

        try {
            $files = new Client()->createServerRequestFromGlobals([], [], [], [], [
                'avatar' => ['name' => 'me.png', 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => 3],
            ])->getUploadedFiles();

            expect(array_keys($files))->toBe(['avatar'])
                ->and((string) $files['avatar']->getStream())->toBe('abc')
                ->and($files['avatar']->getSize())->toBe(3)
                ->and($files['avatar']->getError())->toBe(UPLOAD_ERR_OK)
                ->and($files['avatar']->getClientFilename())->toBe('me.png')
                ->and($files['avatar']->getClientMediaType())->toBe('image/png');
        } finally {
            unlink($path);
        }
    });

    it('keeps the error of an upload that failed, without opening its file', function (): void {
        $streams = new RecordingStreamFactory();
        Discover::fake(StreamFactoryInterface::class, $streams);

        $files = new Client()->createServerRequestFromGlobals([], [], [], [], [
            'avatar' => ['name' => 'me.png', 'type' => '', 'tmp_name' => '/tmp/never-written', 'error' => UPLOAD_ERR_CANT_WRITE, 'size' => 0],
        ])->getUploadedFiles();

        expect($files['avatar']->getError())->toBe(UPLOAD_ERR_CANT_WRITE)
            ->and($files['avatar']->getSize())->toBe(0)
            ->and($streams->opened)->toBe([['php://input', 'r']]);
    });

    it('untangles the files of a field that is an array', function (): void {
        $path = (string) tempnam(sys_get_temp_dir(), 'psr');
        file_put_contents($path, 'abc');

        try {
            $files = new Client()->createServerRequestFromGlobals([], [], [], [], [
                'documents' => [
                    'name' => ['passport' => 'passport.pdf', 'letters' => ['first.txt', '']],
                    'type' => ['passport' => 'application/pdf', 'letters' => ['text/plain', '']],
                    'tmp_name' => ['passport' => $path, 'letters' => [$path, '']],
                    'error' => ['passport' => UPLOAD_ERR_OK, 'letters' => [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE]],
                    'size' => ['passport' => 3, 'letters' => [3, 0]],
                ],
            ])->getUploadedFiles();

            expect(array_keys($files['documents']))->toBe(['passport', 'letters'])
                ->and($files['documents']['passport']->getClientFilename())->toBe('passport.pdf')
                ->and($files['documents']['passport']->getClientMediaType())->toBe('application/pdf')
                ->and($files['documents']['passport']->getSize())->toBe(3)
                ->and((string) $files['documents']['passport']->getStream())->toBe('abc')
                ->and($files['documents']['letters'])->toHaveCount(2)
                ->and($files['documents']['letters'][0]->getClientFilename())->toBe('first.txt')
                ->and($files['documents']['letters'][1]->getError())->toBe(UPLOAD_ERR_NO_FILE);
        } finally {
            unlink($path);
        }
    });

    it('accepts files that are already grouped by field', function (): void {
        $files = new Client()->createServerRequestFromGlobals([], [], [], [], [
            'documents' => ['passport' => ['name' => 'passport.pdf', 'type' => 'application/pdf', 'tmp_name' => '', 'error' => UPLOAD_ERR_PARTIAL, 'size' => 0]],
            'stray' => 'not a file',
        ])->getUploadedFiles();

        expect(array_keys($files))->toBe(['documents'])
            ->and($files['documents']['passport']->getError())->toBe(UPLOAD_ERR_PARTIAL)
            ->and($files['documents']['passport']->getClientFilename())->toBe('passport.pdf');
    });

    it('reads the superglobals when it is given nothing', function (): void {
        $original = [$_SERVER, $_GET, $_POST, $_COOKIE, $_FILES];
        $_SERVER = ['REQUEST_METHOD' => 'POST', 'HTTP_HOST' => 'example.com', 'REQUEST_URI' => '/from-globals', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded'];
        $_GET = ['page' => '2'];
        $_POST = ['name' => 'Ada'];
        $_COOKIE = ['session' => 'abc'];
        $_FILES = ['avatar' => ['name' => '', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0]];

        try {
            $request = new Client()->createServerRequestFromGlobals();

            expect((string) $request->getUri())->toBe('http://example.com/from-globals')
                ->and($request->getMethod())->toBe('POST')
                ->and($request->getQueryParams())->toBe(['page' => '2'])
                ->and($request->getParsedBody())->toBe(['name' => 'Ada'])
                ->and($request->getCookieParams())->toBe(['session' => 'abc'])
                ->and($request->getUploadedFiles()['avatar']->getError())->toBe(UPLOAD_ERR_NO_FILE);
        } finally {
            [$_SERVER, $_GET, $_POST, $_COOKIE, $_FILES] = $original;
        }
    });
});
