<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Matrix;

use Closure;

final readonly class Runner
{
    /**
     * @param Closure(list<string>, string): array{int, string} $execute
     */
    public function __construct(
        public string $root,
        public string $work,
        public Closure $execute,
        public string $php = PHP_BINARY,
        public string $composer = 'composer',
    ) {}

    public function run(Cell $cell): Result
    {
        $directory = "{$this->work}/{$cell->slug()}";

        if (!is_dir($directory)) {
            mkdir($directory, 0o777, true);
        }

        file_put_contents($directory . '/composer.json', json_encode($this->manifest($cell), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $update = [$this->composer, 'update', '--no-interaction', '--no-progress', '--prefer-stable', ...($cell->lowest ? ['--prefer-lowest'] : [])];
        [$code] = ($this->execute)($update, $directory);
        $override = 0 !== $code;

        if ($override) {
            [$code, $output] = ($this->execute)([...$update, '--ignore-platform-req=php+'], $directory);

            if (0 !== $code) {
                return new Result($cell, Status::Unresolvable, detail: self::problem($output));
            }
        }

        $probe = [$this->php, "{$this->root}/tools/matrix/probe.php", "{$directory}/vendor/autoload.php", json_encode(['package' => $cell->package, 'builds' => $cell->builds], JSON_THROW_ON_ERROR)];
        [$code, $output] = ($this->execute)($probe, $directory);
        $report = self::report($output);

        if (0 === $code) {
            return new Result($cell, Status::Passed, $report['version'] ?? null, $override);
        }

        return new Result($cell, $override ? Status::Unsupported : Status::Failed, override: $override, detail: $report['error'] ?? self::fatal($output));
    }

    /**
     * @return array<string, mixed>
     */
    private function manifest(Cell $cell): array
    {
        $require = ['php' => '>=8.5', 'psr-discovery/discovery' => '2.x-dev', $cell->package => $cell->term];

        foreach ($cell->requires as $package) {
            $require[$package] ??= '>=1.0';
        }

        if ($cell->engine) {
            $require['nyholm/psr7'] ??= '^1.0';
        }

        return [
            'name' => 'psr-discovery/matrix-cell',
            'type' => 'project',
            'require' => $require,
            'repositories' => [[
                'type' => 'path',
                'url' => "{$this->root}/packages/discovery",
                'options' => ['symlink' => true, 'versions' => ['psr-discovery/discovery' => '2.x-dev']],
            ]],
            'minimum-stability' => 'stable',
            'config' => ['allow-plugins' => false, 'policy' => ['advisories' => ['block' => false]], 'sort-packages' => true],
        ];
    }

    /**
     * @return array{version?: string, error?: string}
     */
    private static function report(string $output): array
    {
        $lines = array_reverse(explode("\n", trim($output)));
        $line = array_find($lines, static fn(string $line): bool => str_starts_with($line, '{'));
        return null === $line ? [] : self::fields(json_decode($line, true));
    }

    /**
     * @return array{version?: string, error?: string}
     */
    private static function fields(mixed $decoded): array
    {
        return [
            ...(is_array($decoded) && is_string($decoded['version'] ?? null) ? ['version' => $decoded['version']] : []),
            ...(is_array($decoded) && is_string($decoded['error'] ?? null) ? ['error' => $decoded['error']] : []),
        ];
    }

    private static function problem(string $output): string
    {
        $parts = explode('Problem 1', $output, 2);

        if (!isset($parts[1])) {
            return self::last($output);
        }

        $problem = explode("\n\n", trim($parts[1]), 2)[0];

        return implode(' ', array_map(static fn(string $line): string => ltrim(trim($line), '- '), explode("\n", $problem)));
    }

    private static function fatal(string $output): string
    {
        $line = array_find(explode("\n", $output), static fn(string $line): bool => str_contains($line, 'Fatal error:'));

        return null === $line ? self::last($output) : trim(substr($line, (int) strpos($line, 'Fatal error:') + 12));
    }

    private static function last(string $output): string
    {
        $lines = array_values(array_filter(array_map(trim(...), explode("\n", $output)), static fn(string $line): bool => '' !== $line));

        return $lines[count($lines) - 1] ?? '';
    }
}
