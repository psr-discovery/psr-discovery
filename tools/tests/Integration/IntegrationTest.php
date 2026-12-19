<?php

declare(strict_types=1);

use PsrDiscovery\Tools\Integration\Cell;
use PsrDiscovery\Tools\Integration\InvalidScenario;
use PsrDiscovery\Tools\Integration\Report;
use PsrDiscovery\Tools\Integration\Result;
use PsrDiscovery\Tools\Integration\Runner;
use PsrDiscovery\Tools\Integration\Scenarios;
use PsrDiscovery\Tools\Integration\Status;
use PsrDiscovery\Tools\Integration\Suite;

/**
 * @param array<string, string> $files
 */
function integrationFiles(string $directory, array $files): string
{
    foreach ($files as $path => $content) {
        if (!is_dir(dirname("{$directory}/{$path}"))) {
            mkdir(dirname("{$directory}/{$path}"), 0o777, true);
        }

        file_put_contents("{$directory}/{$path}", $content);
    }

    return $directory;
}

function integrationScenario(mixed $definition): string
{
    return '<?php return ' . var_export($definition, true) . ';';
}

/**
 * @param array<string, mixed> $overrides
 */
function integrationCell(array $overrides = []): Cell
{
    return new Cell(...[
        'id' => 'framework-2',
        'scenario' => 'framework',
        'description' => 'A framework.',
        'require' => ['fixture/framework' => '^2.0'],
        'expect' => [...array_fill_keys(array_keys(Suite::interfaces()), null), 'logger' => 'Fixture\\Logger from the container'],
        ...$overrides,
    ]);
}

/**
 * @param list<array{string, array<string, string>}> $calls
 * @param array<string, mixed>|null $report
 */
function integrationExecute(array &$calls, int $install = 0, int $check = 0, ?array $report = [], string $output = ''): Closure
{
    return function (array $command, string $directory, array $environment) use (&$calls, $install, $check, $report, $output): array {
        $calls[] = [implode(' ', $command), $environment];

        if ('update' === $command[1]) {
            return [$install, $output];
        }

        if (null !== $report) {
            file_put_contents((string) end($command), json_encode($report, JSON_THROW_ON_ERROR));
        }

        return [$check, $output];
    };
}

describe('suite', function (): void {
    it('reads the interfaces from the shortcuts of the facade', function (): void {
        expect(Suite::interfaces())->toBe([
            'cache' => 'Psr\\Cache\\CacheItemPoolInterface',
            'clock' => 'Psr\\Clock\\ClockInterface',
            'container' => 'Psr\\Container\\ContainerInterface',
            'eventDispatcher' => 'Psr\\EventDispatcher\\EventDispatcherInterface',
            'httpClient' => 'Psr\\Http\\Client\\ClientInterface',
            'httpRequestFactory' => 'Psr\\Http\\Message\\RequestFactoryInterface',
            'httpResponseFactory' => 'Psr\\Http\\Message\\ResponseFactoryInterface',
            'httpServerRequestFactory' => 'Psr\\Http\\Message\\ServerRequestFactoryInterface',
            'httpStreamFactory' => 'Psr\\Http\\Message\\StreamFactoryInterface',
            'httpUploadedFileFactory' => 'Psr\\Http\\Message\\UploadedFileFactoryInterface',
            'httpUriFactory' => 'Psr\\Http\\Message\\UriFactoryInterface',
            'logger' => 'Psr\\Log\\LoggerInterface',
            'simpleCache' => 'Psr\\SimpleCache\\CacheInterface',
        ])
            ->and(Suite::factories())->toBe(['httpRequestFactory', 'httpResponseFactory', 'httpServerRequestFactory', 'httpStreamFactory', 'httpUploadedFileFactory', 'httpUriFactory']);
    });
});

describe('scenarios', function (): void {
    beforeEach(function (): void {
        $this->directory = sys_get_temp_dir() . '/psr-discovery-integration-' . bin2hex(random_bytes(4));
    });

    afterEach(function (): void {
        exec('rm -rf ' . escapeshellarg($this->directory));
    });

    it('names the framework of a scenario: the first package each of its versions requires', function (): void {
        integrationFiles($this->directory, [
            'scenarios/bare.php' => integrationScenario(['require' => ['fixture/psr7' => '^1.0']]),
            'scenarios/framework.php' => integrationScenario([
                'require' => ['fixture/psr7' => '^1.0'],
                'versions' => [
                    '1' => ['require' => ['fixture/framework' => '^1.0']],
                    '2' => ['require' => ['fixture/framework' => '^2.0', 'fixture/psr7' => '^2.0']],
                    'other' => ['require' => ['fixture/other' => '*']],
                    'plain' => [],
                ],
            ]),
        ]);

        expect(Scenarios::frameworks($this->directory))->toBe(['framework' => ['fixture/framework' => ['^1.0', '^2.0'], 'fixture/other' => ['*']]]);
    });

    it('makes one cell for a scenario and one for each of its versions', function (): void {
        integrationFiles($this->directory, [
            'apps/boot.php' => '<?php return static fn() => null;',
            'apps/app.php' => '<?php return static fn() => null;',
            'scenarios/bare.php' => integrationScenario([]),
            'scenarios/framework.php' => integrationScenario([
                'description' => 'A framework.',
                'require' => ['fixture/psr7' => '^1.0'],
                'replace' => ['fixture/old' => '*'],
                'composer' => ['--no-dev'],
                'plugins' => ['fixture/plugin'],
                'extra' => ['fixture' => ['groups' => ['web' => '$common']]],
                'bootstrap' => 'apps/boot.php',
                'testing' => true,
                'skip' => ['cache' => 'It stores nothing.'],
                'expect' => ['httpFactories' => 'Fixture\\Factory from fixture/psr7', 'httpUriFactory' => null, 'logger' => 'Fixture\\Logger from the container'],
                'suggest' => ['clock' => 'fixture/clock', 'simpleCache' => 'fixture/cache'],
                'versions' => [
                    '1' => ['require' => ['fixture/framework' => '^1.0'], 'php' => ['8.5', '8.5'], 'expect' => ['logger' => null], 'suggest' => ['clock' => 'fixture/other']],
                    '2' => ['require' => ['fixture/framework' => '^2.0', 'fixture/psr7' => '^2.0'], 'app' => 'apps/app.php', 'description' => 'The second major.', 'testing' => false, 'php' => ['8.6', null]],
                ],
            ]),
        ]);

        [$bare, $first, $second] = Scenarios::load($this->directory);

        expect([$bare->id, $first->id, $second->id])->toBe(['bare', 'framework-1', 'framework-2'])
            ->and([$bare->scenario, $first->scenario])->toBe(['bare', 'framework'])
            ->and($bare)->toEqual(new Cell('bare', 'bare', 'bare', [], array_fill_keys(array_keys(Suite::interfaces()), null)))
            ->and([$bare->minimumPhp, $bare->maximumPhp])->toBe(['8.5', null])
            ->and($first->description)->toBe('A framework.')
            ->and($first->require)->toBe(['fixture/psr7' => '^1.0', 'fixture/framework' => '^1.0'])
            ->and($first->replace)->toBe(['fixture/old' => '*'])
            ->and($first->composer)->toBe(['--no-dev'])
            ->and($first->plugins)->toBe(['fixture/plugin'])
            ->and($first->extra)->toBe(['fixture' => ['groups' => ['web' => '$common']]])
            ->and($bare->extra)->toBe([])
            ->and($first->bootstrap)->toBe($this->directory . '/apps/boot.php')
            ->and($first->app)->toBeNull()
            ->and($first->testing)->toBeTrue()
            ->and($first->skip)->toBe(['cache' => 'It stores nothing.'])
            ->and($first->suggest)->toBe(['clock' => 'fixture/other', 'simpleCache' => 'fixture/cache'])
            ->and($second->suggest)->toBe(['clock' => 'fixture/clock', 'simpleCache' => 'fixture/cache'])
            ->and($bare->suggest)->toBe([])
            ->and([$first->minimumPhp, $first->maximumPhp])->toBe(['8.5', '8.5'])
            ->and(array_filter($first->expect, static fn(?string $found): bool => null !== $found))->toBe([
                'httpRequestFactory' => 'Fixture\\Factory from fixture/psr7',
                'httpResponseFactory' => 'Fixture\\Factory from fixture/psr7',
                'httpServerRequestFactory' => 'Fixture\\Factory from fixture/psr7',
                'httpStreamFactory' => 'Fixture\\Factory from fixture/psr7',
                'httpUploadedFileFactory' => 'Fixture\\Factory from fixture/psr7',
            ])
            ->and(array_keys($first->expect))->toBe(array_keys(Suite::interfaces()))
            ->and($second->description)->toBe('The second major.')
            ->and($second->require)->toBe(['fixture/psr7' => '^2.0', 'fixture/framework' => '^2.0'])
            ->and($second->app)->toBe($this->directory . '/apps/app.php')
            ->and($second->testing)->toBeFalse()
            ->and($second->expect['logger'])->toBe('Fixture\\Logger from the container')
            ->and([$second->minimumPhp, $second->maximumPhp])->toBe(['8.6', null]);
    });

    it('reads a suggestion for httpFactories as one for each factory that is not named itself', function (): void {
        integrationFiles($this->directory, ['scenarios/slim.php' => integrationScenario(['suggest' => ['httpFactories' => 'fixture/psr7', 'httpUriFactory' => 'fixture/uri', 'clock' => 'fixture/clock']])]);

        expect(Scenarios::load($this->directory)[0]->suggest)->toBe([
            'clock' => 'fixture/clock',
            'httpRequestFactory' => 'fixture/psr7',
            'httpResponseFactory' => 'fixture/psr7',
            'httpServerRequestFactory' => 'fixture/psr7',
            'httpStreamFactory' => 'fixture/psr7',
            'httpUploadedFileFactory' => 'fixture/psr7',
            'httpUriFactory' => 'fixture/uri',
        ]);
    });

    it('rejects a scenario it cannot read', function (mixed $definition, string $message): void {
        integrationFiles($this->directory, ['scenarios/broken.php' => integrationScenario($definition)]);

        expect(fn(): array => Scenarios::load($this->directory))->toThrow(InvalidScenario::class, $message);
    })->with([
        'no array' => ['broken', 'broken: the file must return an array.'],
        'an unknown key' => [['colour' => 'red', 'require' => []], 'broken: unknown keys: colour.'],
        'versions that are no array' => [['versions' => '1'], 'broken: versions must map each version to an array.'],
        'a version that is no array' => [['versions' => ['1' => '^1.0']], 'broken: versions must map each version to an array.'],
        'an unknown key in a version' => [['versions' => ['1' => ['versions' => []]]], 'broken-1: unknown keys: versions.'],
        'a description that is no string' => [['description' => 1], 'broken: description must be a string.'],
        'requirements that are no array' => [['require' => 'fixture/psr7'], 'broken: require must map names to strings.'],
        'a requirement that is no string' => [['versions' => ['1' => ['require' => ['fixture/psr7' => 1]]]], 'broken-1: require must map names to strings.'],
        'flags that are no list' => [['composer' => ['flag' => '--no-dev']], 'broken: composer must be a list of strings.'],
        'a plugin that is no string' => [['plugins' => [true]], 'broken: plugins must be a list of strings.'],
        'extra that is no array' => [['extra' => 'fixture'], 'broken: extra must be an array.'],
        'testing that is no boolean' => [['testing' => 'yes'], 'broken: testing must be true or false.'],
        'a PHP range of one' => [['php' => ['8.5']], "broken: php must be [lowest, highest] such as ['8.5', '8.6'], or [lowest, null] where no version is too new."],
        'a PHP range that is no list' => [['php' => ['lowest' => '8.5', 'highest' => null]], "broken: php must be [lowest, highest] such as ['8.5', '8.6'], or [lowest, null] where no version is too new."],
        'a PHP version with a patch' => [['php' => ['8.5.1', null]], "broken: php must be [lowest, highest] such as ['8.5', '8.6'], or [lowest, null] where no version is too new."],
        'a PHP range that ends before it starts' => [['php' => ['8.6', '8.5']], "broken: php must be [lowest, highest] such as ['8.5', '8.6'], or [lowest, null] where no version is too new."],
        'an expectation for an unknown method' => [['expect' => ['log' => null]], 'broken: expect names unknown methods: log.'],
        'an expectation that is no string' => [['expect' => ['logger' => false]], 'broken: expect must map each method to a string or null.'],
        'a skip for an unknown method' => [['skip' => ['monolog/monolog' => 'It writes nowhere.']], 'broken: skip names unknown methods: monolog/monolog.'],
        'a suggestion for an unknown method' => [['suggest' => ['log' => 'fixture/log']], 'broken: suggest names unknown methods: log.'],
        'a suggestion that is no string' => [['suggest' => ['clock' => null]], 'broken: suggest must map names to strings.'],
        'a bootstrap that does not exist' => [['bootstrap' => 'apps/missing.php'], 'broken: apps/missing.php does not exist.'],
        'an app that is no string' => [['app' => ['apps/app.php']], 'broken: app must be a string.'],
    ]);

    it('keeps the cells named by id, by scenario or by pattern', function (): void {
        $cells = [integrationCell(['id' => 'bare', 'scenario' => 'bare']), integrationCell(['id' => 'framework-1']), integrationCell(), integrationCell(['id' => 'other-2', 'scenario' => 'other'])];
        $ids = static fn(array $cells): array => array_map(static fn(Cell $cell): string => $cell->id, $cells);

        expect($ids(Scenarios::only($cells, ['framework'])))->toBe(['framework-1', 'framework-2'])
            ->and($ids(Scenarios::only($cells, ['other-2', 'bare'])))->toBe(['bare', 'other-2'])
            ->and($ids(Scenarios::only($cells, ['*-2'])))->toBe(['framework-2', 'other-2'])
            ->and($ids(Scenarios::only($cells, [])))->toBe(['bare', 'framework-1', 'framework-2', 'other-2'])
            ->and(fn(): array => Scenarios::only($cells, ['bare', 'laravel', 'slim-*']))->toThrow(InvalidScenario::class, 'No scenario matches laravel, slim-*.');
    });

    it('splits the cells into shards that together cover every cell once', function (): void {
        $cells = array_map(static fn(int $number): Cell => integrationCell(['id' => "cell-{$number}"]), range(1, 8));
        $shards = [Scenarios::shard($cells, 1, 3), Scenarios::shard($cells, 2, 3), Scenarios::shard($cells, 3, 3)];

        expect(array_map(count(...), $shards))->toBe([3, 3, 2])
            ->and(array_merge(...$shards))->toEqualCanonicalizing($cells)
            ->and(fn(): array => Scenarios::shard($cells, 4, 3))->toThrow(InvalidScenario::class, 'Shard 4/3 does not exist.')
            ->and(fn(): array => Scenarios::shard($cells, 0, 3))->toThrow(InvalidScenario::class, 'Shard 0/3 does not exist.');
    });

    it('reads every scenario of the repository', function (): void {
        $cells = Scenarios::load(dirname(__DIR__, 3) . '/integration');
        $ids = array_map(static fn(Cell $cell): string => $cell->id, $cells);

        expect($ids)->not->toBeEmpty()
            ->and($ids)->toBe(array_values(array_unique($ids)))
            ->and($ids)->toContain('bare');
    });
});

describe('cell', function (): void {
    it('runs on the PHP versions inside its range', function (): void {
        $open = integrationCell();
        $closed = integrationCell(['minimumPhp' => '8.5', 'maximumPhp' => '8.5']);
        $late = integrationCell(['minimumPhp' => '8.6']);

        expect([$open->runs('8.5'), $open->runs('8.10')])->toBe([true, true])
            ->and([$closed->runs('8.5'), $closed->runs('8.6')])->toBe([true, false])
            ->and([$late->runs('8.5'), $late->runs('8.6')])->toBe([false, true]);
    });
});

describe('runner', function (): void {
    beforeEach(function (): void {
        $this->work = sys_get_temp_dir() . '/psr-discovery-integration-' . bin2hex(random_bytes(4));
        $this->packages = ['psr-discovery/cakephp', 'psr-discovery/discovery'];
    });

    afterEach(function (): void {
        exec('rm -rf ' . escapeshellarg($this->work));
    });

    it('installs the cell next to the local packages and checks what is discovered there', function (): void {
        $calls = [];
        $report = [
            'checks' => [
                ['name' => 'logger writes a record', 'passed' => true, 'detail' => ''],
                ['name' => 'cache is exercised', 'passed' => null, 'detail' => 'It stores nothing.'],
            ],
            'discovered' => ['clock' => null, 'logger' => 'Fixture\\Logger from the container'],
            'versions' => ['fixture/framework' => '2.3.1', 'fixture/missing' => null],
        ];
        $runner = new Runner('/repo', $this->work, integrationExecute($calls, report: $report), $this->packages, 'php', 'composer', '8.5');
        $result = $runner->run(integrationCell(['bootstrap' => '/repo/integration/apps/boot.php', 'skip' => ['cache' => 'It stores nothing.']]));
        $directory = $this->work . '/framework-2';

        expect($result->status)->toBe(Status::Passed)
            ->and($result->failures)->toBe([])
            ->and($result->notes)->toBe(['skipped cache is exercised: It stores nothing.'])
            ->and($result->discovered)->toBe(['clock' => null, 'logger' => 'Fixture\\Logger from the container'])
            ->and($result->versions)->toBe(['fixture/framework' => '2.3.1'])
            ->and($calls)->toBe([
                ['composer update --no-interaction --no-progress --no-audit --prefer-dist --no-plugins --no-scripts', []],
                ["php /repo/integration/runtime/check.php {$directory}/vendor/autoload.php {$directory}/check-input.json {$directory}/check-output.json", []],
            ])
            ->and(json_decode((string) file_get_contents("{$directory}/composer.json"), true))->toBe([
                'name' => 'psr-discovery/integration-cell',
                'type' => 'project',
                'require' => ['php' => '>=8.5', 'psr-discovery/discovery' => '2.x-dev', 'fixture/framework' => '^2.0'],
                'repositories' => [['type' => 'path', 'url' => '/repo/packages/*', 'options' => ['symlink' => true, 'versions' => ['psr-discovery/cakephp' => '2.x-dev', 'psr-discovery/discovery' => '2.x-dev']]]],
                'minimum-stability' => 'stable',
                'config' => ['allow-plugins' => false, 'policy' => ['advisories' => ['block' => false]], 'sort-packages' => true],
            ])
            ->and(array_keys(json_decode((string) file_get_contents("{$directory}/composer.json"), true)))->not->toContain('extra', 'replace')
            ->and(json_decode((string) file_get_contents("{$directory}/check-input.json"), true))->toBe([
                'app' => null,
                'bootstrap' => '/repo/integration/apps/boot.php',
                'interfaces' => Suite::interfaces(),
                'packages' => '/repo/packages',
                'project' => $directory,
                'require' => ['fixture/framework'],
                'skip' => ['cache' => 'It stores nothing.'],
            ]);
    });

    it('passes the flags, plugins, replacements and the testing switch of the cell on', function (): void {
        $calls = [];
        $cell = integrationCell(['composer' => ['--no-dev', '--classmap-authoritative'], 'plugins' => ['fixture/plugin'], 'extra' => ['fixture' => ['web' => true]], 'replace' => ['fixture/old' => '*'], 'testing' => true, 'app' => '/repo/integration/apps/app.php', 'expect' => []]);
        $result = new Runner('/repo', $this->work, integrationExecute($calls), $this->packages, 'php', 'composer', '8.5')->run($cell);
        $manifest = json_decode((string) file_get_contents($this->work . '/framework-2/composer.json'), true);
        $input = json_decode((string) file_get_contents($this->work . '/framework-2/check-input.json'), true);

        expect($result->status)->toBe(Status::Passed)
            ->and($calls[0])->toBe(['composer update --no-interaction --no-progress --no-audit --prefer-dist --no-dev --classmap-authoritative', []])
            ->and($calls[1][1])->toBe(['PSR_DISCOVERY_TESTING' => '1'])
            ->and($manifest['replace'])->toBe(['fixture/old' => '*'])
            ->and($manifest['extra'])->toBe(['fixture' => ['web' => true]])
            ->and($manifest['config']['allow-plugins'])->toBe(['fixture/plugin' => true])
            ->and($input['app'])->toBe('/repo/integration/apps/app.php');
    });

    it('skips a cell the running PHP is outside the range of', function (): void {
        $calls = [];
        $result = new Runner('/repo', $this->work, integrationExecute($calls), $this->packages, 'php', 'composer', '8.6')->run(integrationCell(['maximumPhp' => '8.5']));

        expect($result->status)->toBe(Status::Skipped)
            ->and($calls)->toBe([])
            ->and(is_dir($this->work))->toBeFalse();
    });

    it('fails a cell Composer cannot install, with the end of what Composer said', function (): void {
        $calls = [];
        $output = implode("\n", array_map(static fn(int $line): string => "line {$line}", range(1, 30)));
        $result = new Runner('/repo', $this->work, integrationExecute($calls, install: 2, output: $output), $this->packages, 'php', 'composer', '8.5')->run(integrationCell());

        expect($result->status)->toBe(Status::Failed)
            ->and($result->failures)->toBe(["composer update failed:\n" . implode("\n", array_map(static fn(int $line): string => "line {$line}", range(11, 30)))])
            ->and($calls)->toHaveCount(1);
    });

    it('fails a cell whose checks did not finish', function (): void {
        $calls = [];
        $crashed = new Runner('/repo', $this->work, integrationExecute($calls, check: 255, report: ['discovered' => []], output: 'PHP Fatal error:  boom'), $this->packages, 'php', 'composer', '8.5')->run(integrationCell());
        $silent = new Runner('/repo', $this->work, integrationExecute($calls, report: null), $this->packages, 'php', 'composer', '8.5')->run(integrationCell());

        expect($crashed->status)->toBe(Status::Failed)
            ->and($crashed->failures)->toBe(["the checks did not finish:\nPHP Fatal error:  boom"])
            ->and($silent->status)->toBe(Status::Failed)
            ->and($silent->failures)->toBe(["the checks did not finish:\n"]);
    });

    it('fails a cell that discovers something else than it expects, or whose checks fail', function (): void {
        $calls = [];
        $report = [
            'checks' => [
                ['name' => 'httpClient sends a request', 'passed' => false, 'detail' => 'the server answered 500'],
                ['name' => 'the suite raises no deprecation', 'passed' => false, 'detail' => ''],
                'not a check',
            ],
            'discovered' => ['clock' => 'Fixture\\Clock from fixture/clock', 'logger' => 'Fixture\\Other from fixture/log', 'cache' => 7],
            'versions' => 'none',
        ];
        $result = new Runner('/repo', $this->work, integrationExecute($calls, report: $report), $this->packages, 'php', 'composer', '8.5')->run(integrationCell());

        expect($result->status)->toBe(Status::Failed)
            ->and($result->versions)->toBe([])
            ->and($result->failures)->toBe([
                'clock: expected nothing, found Fixture\\Clock from fixture/clock',
                'logger: expected Fixture\\Logger from the container, found Fixture\\Other from fixture/log',
                'httpClient sends a request: the server answered 500',
                'the suite raises no deprecation',
                'an unreadable check',
            ]);
    });

    it('fails a cell whose error suggests another package than the scenario names', function (): void {
        $calls = [];
        $cell = integrationCell(['expect' => array_fill_keys(array_keys(Suite::interfaces()), null), 'suggest' => ['cache' => 'fixture/cache', 'clock' => 'fixture/clock', 'httpClient' => 'fixture/client']]);
        $run = fn(mixed $suggested, bool $record = false): Result => new Runner('/repo', $this->work, integrationExecute($calls, report: ['suggested' => $suggested]), $this->packages, 'php', 'composer', '8.5', $record)->run($cell);

        expect($run(['cache' => 'fixture/cache', 'clock' => 'fixture/clock', 'httpClient' => 'fixture/client', 'logger' => null])->status)->toBe(Status::Passed)
            ->and($run(['cache' => 'fixture/cache', 'clock' => 'fixture/other', 'httpClient' => null])->failures)->toBe([
                'clock: expected the suggestion fixture/clock, found fixture/other',
                'httpClient: expected the suggestion fixture/client, found none',
            ])
            ->and($run('none')->failures)->toHaveCount(3)
            ->and($run([], true)->status)->toBe(Status::Passed);
    });

    it('reads a * in an expectation as any characters, for a class whose name is generated', function (): void {
        $calls = [];
        $cell = integrationCell(['expect' => ['container' => 'Container*\\Fixture.Kernel*Container from the container']]);
        $run = fn(?string $container): Result => new Runner('/repo', $this->work, integrationExecute($calls, report: ['discovered' => ['container' => $container]]), $this->packages, 'php', 'composer', '8.5')->run($cell);

        expect($run('ContainerZWShtgf\\Fixture.KernelProdContainer from the container')->status)->toBe(Status::Passed)
            ->and($run('Container\\Fixture.KernelContainer from the container')->status)->toBe(Status::Passed)
            ->and($run('ContainerZWShtgf\\Fixture.KernelProdContainer from fixture/di')->failures)->toBe(['container: expected Container*\\Fixture.Kernel*Container from the container, found ContainerZWShtgf\\Fixture.KernelProdContainer from fixture/di'])
            ->and($run('ContainerZWShtgf\\FixtureXKernelProdContainer from the container')->status)->toBe(Status::Failed)
            ->and($run('AContainerZWShtgf\\Fixture.KernelProdContainer from the container')->status)->toBe(Status::Failed)
            ->and($run("ContainerZWShtgf\\Fixture.KernelProdContainer from the container\n")->status)->toBe(Status::Failed)
            ->and($run(null)->failures)->toBe(['container: expected Container*\\Fixture.Kernel*Container from the container, found nothing']);
    });

    it('compares nothing with the expectations while recording', function (): void {
        $calls = [];
        $report = ['checks' => [['name' => 'the app runs', 'passed' => false, 'detail' => 'RuntimeException: boom']], 'discovered' => ['clock' => 'Fixture\\Clock from fixture/clock']];
        $recorded = new Runner('/repo', $this->work, integrationExecute($calls, report: ['discovered' => ['clock' => 'Fixture\\Clock from fixture/clock']]), $this->packages, 'php', 'composer', '8.5', true)->run(integrationCell());
        $failed = new Runner('/repo', $this->work, integrationExecute($calls, report: $report), $this->packages, 'php', 'composer', '8.5', true)->run(integrationCell());

        expect($recorded->status)->toBe(Status::Passed)
            ->and($recorded->discovered)->toBe(['clock' => 'Fixture\\Clock from fixture/clock'])
            ->and($failed->status)->toBe(Status::Failed)
            ->and($failed->failures)->toBe(['the app runs: RuntimeException: boom']);
    });
});

describe('report', function (): void {
    it('lists failures first, counts every status and shows what failed', function (): void {
        $results = [
            new Result(integrationCell(), Status::Passed, versions: ['fixture/framework' => '2.3.1', 'psr-discovery/http' => '2.x-dev', 'fixture/psr7' => '1.0.0', 'fixture/a' => '1.0.0', 'fixture/b' => '1.0.0'], notes: ['skipped cache is exercised: It stores nothing.']),
            new Result(integrationCell(['id' => 'old-1']), Status::Skipped),
            new Result(integrationCell(['id' => 'framework-1']), Status::Failed, ['logger: expected Fixture\\Logger from the container, found nothing', "composer update failed:\nProblem 1"], versions: ['fixture/framework' => '1.9.0']),
        ];
        $report = new Report($results, '8.5');

        expect($report->failed())->toBeTrue()
            ->and(new Report([$results[0], $results[1]], '8.5')->failed())->toBeFalse()
            ->and($report->markdown())->toBe(<<<'MD'
                ## Integration on PHP 8.5

                1 passed, 1 failed, 1 skipped.

                | Cell | Status | Installed |
                | --- | --- | --- |
                | framework-1 | failed | fixture/framework 1.9.0 |
                | framework-2 | passed | fixture/framework 2.3.1, fixture/psr7 1.0.0, fixture/a 1.0.0 and 1 more |
                | old-1 | skipped |  |

                ### framework-1

                ~~~text
                logger: expected Fixture\Logger from the container, found nothing
                composer update failed:
                Problem 1
                ~~~

                ### framework-2

                ~~~text
                skipped cache is exercised: It stores nothing.
                ~~~

                MD);
    });

    it('writes what a cell discovered as the expectations of its scenario', function (): void {
        $factories = array_fill_keys(Suite::factories(), 'Fixture\\Factory from fixture/psr7');
        $shared = new Result(integrationCell(), Status::Passed, discovered: ['cache' => null, 'clock' => 'Fixture\\Clock from fixture/clock', ...$factories, 'logger' => 'Fixture\\Logger from the container']);
        $mixed = new Result(integrationCell(), Status::Passed, discovered: [...$factories, 'httpUriFactory' => 'Fixture\\Uri from fixture/uri', 'httpStreamFactory' => null]);
        $nothing = new Result(integrationCell(['id' => 'bare']), Status::Passed, discovered: [...array_fill_keys(Suite::factories(), null), 'logger' => null]);

        expect(Report::recorded($shared))->toBe(<<<'PHP'
            framework-2
                'expect' => [
                    'clock' => 'Fixture\Clock from fixture/clock',
                    'httpFactories' => 'Fixture\Factory from fixture/psr7',
                    'logger' => 'Fixture\Logger from the container',
                ],

            PHP)
            ->and(Report::recorded($mixed))->toBe(<<<'PHP'
                framework-2
                    'expect' => [
                        'httpRequestFactory' => 'Fixture\Factory from fixture/psr7',
                        'httpResponseFactory' => 'Fixture\Factory from fixture/psr7',
                        'httpServerRequestFactory' => 'Fixture\Factory from fixture/psr7',
                        'httpUploadedFileFactory' => 'Fixture\Factory from fixture/psr7',
                        'httpUriFactory' => 'Fixture\Uri from fixture/uri',
                    ],

                PHP)
            ->and(Report::recorded($nothing))->toBe("bare\n    'expect' => [\n    ],\n");
    });
});
