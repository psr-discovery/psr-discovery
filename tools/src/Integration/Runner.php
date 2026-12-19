<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

use Closure;

final readonly class Runner
{
    /**
     * @param Closure(list<string>, string, array<string, string>): array{int, string} $execute
     * @param list<string> $packages
     */
    public function __construct(
        public string $root,
        public string $work,
        public Closure $execute,
        public array $packages,
        public string $php = PHP_BINARY,
        public string $composer = 'composer',
        public string $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        public bool $record = false,
    ) {}

    public function run(Cell $cell): Result
    {
        if (!$cell->runs($this->version)) {
            return new Result($cell, Status::Skipped);
        }

        $directory = "{$this->work}/{$cell->id}";

        if (!is_dir($directory)) {
            mkdir($directory, 0o777, true);
        }

        file_put_contents("{$directory}/composer.json", json_encode($this->manifest($cell), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $update = [$this->composer, 'update', '--no-interaction', '--no-progress', '--no-audit', '--prefer-dist', ...([] === $cell->plugins ? ['--no-plugins', '--no-scripts'] : []), ...$cell->composer];
        [$code, $output] = ($this->execute)($update, $directory, []);

        if (0 !== $code) {
            return new Result($cell, Status::Failed, ["composer update failed:\n" . self::tail($output)]);
        }

        $files = ["{$directory}/vendor/autoload.php", "{$directory}/check-input.json", "{$directory}/check-output.json"];
        file_put_contents($files[1], json_encode($this->input($cell, $directory), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        file_put_contents($files[2], '');
        [$code, $output] = ($this->execute)([$this->php, "{$this->root}/integration/runtime/check.php", ...$files], $directory, $cell->testing ? ['PSR_DISCOVERY_TESTING' => '1'] : []);
        $report = json_decode((string) file_get_contents($files[2]), true);

        if (0 !== $code || !is_array($report)) {
            return new Result($cell, Status::Failed, ["the checks did not finish:\n" . self::tail($output)]);
        }

        return Result::of($cell, $report, $this->record);
    }

    /**
     * @return array<string, mixed>
     */
    private function input(Cell $cell, string $directory): array
    {
        return [
            'app' => $cell->app,
            'bootstrap' => $cell->bootstrap,
            'interfaces' => Suite::interfaces(),
            'packages' => "{$this->root}/packages",
            'project' => $directory,
            'require' => array_keys($cell->require),
            'skip' => $cell->skip,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function manifest(Cell $cell): array
    {
        return [
            'name' => 'psr-discovery/integration-cell',
            'type' => 'project',
            'require' => ['php' => '>=8.5', 'psr-discovery/discovery' => '2.x-dev', ...$cell->require],
            ...([] === $cell->replace ? [] : ['replace' => $cell->replace]),
            ...([] === $cell->extra ? [] : ['extra' => $cell->extra]),
            'repositories' => [[
                'type' => 'path',
                'url' => "{$this->root}/packages/*",
                'options' => ['symlink' => true, 'versions' => array_fill_keys($this->packages, '2.x-dev')],
            ]],
            'minimum-stability' => 'stable',
            'config' => ['allow-plugins' => [] === $cell->plugins ? false : array_fill_keys($cell->plugins, true), 'policy' => ['advisories' => ['block' => false]], 'sort-packages' => true],
        ];
    }

    private static function tail(string $output): string
    {
        return implode("\n", array_slice(explode("\n", trim($output)), -20));
    }
}
