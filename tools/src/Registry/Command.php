<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Registry;

final readonly class Command
{
    public function __construct(
        public string $path,
        public Generator $generator,
        public string $namespace,
        public string $class,
    ) {}

    public function write(): string
    {
        $directory = dirname($this->path);

        if (!is_dir($directory)) {
            mkdir($directory, 0o777, true);
        }

        file_put_contents($this->path, $this->generator->render($this->namespace, $this->class));
        $registry = $this->generator->registry();
        $builders = [];

        foreach ($registry['builds'] as $entries) {
            foreach ($entries as $entry) {
                $builders[$entry['build']] = true;
            }
        }

        $hints = array_sum(array_map(count(...), $registry['hints']));

        return "Wrote {$this->path}: " . count($builders) . ' builders of ' . count($registry['builds']) . " interfaces, {$hints} hint" . (1 === $hints ? '' : 's') . '.';
    }

    public function check(): bool
    {
        return is_file($this->path) && file_get_contents($this->path) === $this->generator->render($this->namespace, $this->class);
    }
}
