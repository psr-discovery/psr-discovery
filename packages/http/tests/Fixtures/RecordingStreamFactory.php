<?php

declare(strict_types=1);

namespace PsrDiscovery\Http\Tests\Fixtures;

use GuzzleHttp\Psr7\HttpFactory;
use Override;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

final class RecordingStreamFactory implements StreamFactoryInterface
{
    /** @var list<array{string, string}> */
    public array $opened = [];

    /** @var list<StreamInterface> */
    public array $streams = [];

    #[Override]
    public function createStream(string $content = ''): StreamInterface
    {
        return $this->streams[] = new HttpFactory()->createStream($content);
    }

    #[Override]
    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        $this->opened[] = [$filename, $mode];

        return $this->streams[] = new HttpFactory()->createStreamFromFile($filename, $mode);
    }

    #[Override]
    public function createStreamFromResource($resource): StreamInterface
    {
        return $this->streams[] = new HttpFactory()->createStreamFromResource($resource);
    }
}
