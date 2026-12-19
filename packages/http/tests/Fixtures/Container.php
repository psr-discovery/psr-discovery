<?php

declare(strict_types=1);

namespace PsrDiscovery\Http\Tests\Fixtures;

use Closure;
use Override;
use Psr\Container\ContainerInterface;
use RuntimeException;

final class Container implements ContainerInterface
{
    /** @var list<string> */
    public array $asked = [];

    /**
     * @param array<string, Closure(): mixed> $entries
     */
    public function __construct(private readonly array $entries) {}

    #[Override]
    public function get(string $id): mixed
    {
        $this->asked[] = $id;

        return ($this->entries[$id] ?? throw new RuntimeException("The container has no {$id}."))();
    }

    #[Override]
    public function has(string $id): bool
    {
        return isset($this->entries[$id]);
    }
}
