<?php

declare(strict_types=1);

use PsrDiscovery\Tools\Matrix\Cell;
use PsrDiscovery\Tools\Matrix\Cells;
use PsrDiscovery\Tools\Matrix\Changes;
use PsrDiscovery\Tools\Matrix\Report;
use PsrDiscovery\Tools\Matrix\Result;
use PsrDiscovery\Tools\Matrix\Runner;
use PsrDiscovery\Tools\Matrix\Status;
use PsrDiscovery\Tools\Tests\Fixtures\Providers\Valid\Alpha;
use PsrDiscovery\Tools\Tests\Fixtures\Providers\Valid\Beta;

function registryBuilds(): array
{
    return new PsrDiscovery\Tools\Registry\Generator([Alpha::class, Beta::class])->registry()['builds'];
}

function cell(bool $lowest = true, bool $engine = false, bool $testing = false): Cell
{
    return new Cell('fixture/both', '^1.0', $lowest, [Alpha::class . '::both' => ['interfaces' => ['Fixture\\Speaker'], 'testing' => $testing]], $engine, ['psr/log']);
}

/**
 * @param list<array{string, int, string}> $responses
 */
function scripted(array &$calls, array $responses): Closure
{
    return function (array $command, string $cwd) use (&$calls, &$responses): array {
        $calls[] = implode(' ', $command);

        foreach ($responses as $index => [$needle, $code, $output]) {
            if (str_contains(implode(' ', $command), $needle)) {
                unset($responses[$index]);

                return [$code, $output];
            }
        }

        return [0, ''];
    };
}

describe('cells', function (): void {
    it('makes one lowest and one highest cell for every package and range term, grouping its builders', function (): void {
        $cells = Cells::from(registryBuilds());

        expect(array_map(static fn(Cell $cell): string => $cell->id(), $cells))->toBe([
            'fixture/beta >=2.1 <2.5 highest',
            'fixture/beta >=2.1 <2.5 lowest',
            'fixture/both ^1.0 highest',
            'fixture/both ^1.0 lowest',
            'fixture/both ^3.2 highest',
            'fixture/both ^3.2 lowest',
            'fixture/mock ^1.0 highest',
            'fixture/mock ^1.0 lowest',
        ])
            ->and($cells[2]->builds)->toBe([Alpha::class . '::both' => ['interfaces' => ['Fixture\\Speaker', 'Fixture\\Listener'], 'testing' => false]])
            ->and($cells[2]->engine)->toBeTrue()
            ->and($cells[0]->engine)->toBeFalse()
            ->and($cells[6]->builds[Alpha::class . '::mock']['testing'])->toBeTrue();
    });

    it('splits the cells into shards that together cover every cell once', function (): void {
        $cells = Cells::from(registryBuilds());
        $shards = [Cells::shard($cells, 1, 3), Cells::shard($cells, 2, 3), Cells::shard($cells, 3, 3)];

        expect(array_sum(array_map(count(...), $shards)))->toBe(count($cells))
            ->and(array_map(count(...), $shards))->toBe([3, 3, 2])
            ->and(array_merge(...$shards))->toEqualCanonicalizing($cells);
    });

    it('keeps the cells of the builders it is given', function (): void {
        $cells = Cells::only(Cells::from(registryBuilds()), [Beta::class . '::beta']);

        expect(array_map(static fn(Cell $cell): string => $cell->id(), $cells))->toBe(['fixture/beta >=2.1 <2.5 highest', 'fixture/beta >=2.1 <2.5 lowest']);
    });

    it('requires the package that declares each interface a builder serves', function (): void {
        $cells = Cells::from(['Psr\\Container\\ContainerInterface' => [['package' => 'fixture/both', 'constraint' => '^1.0', 'build' => Alpha::class . '::both', 'testing' => false, 'bounds' => []]]]);

        expect($cells[0]->requires)->toBe(['psr/container'])
            ->and(Cells::from(registryBuilds())[0]->requires)->toBe([]);
    });

    it('rejects a shard outside the count', function (): void {
        expect(fn(): array => Cells::shard([], 4, 3))->toThrow(InvalidArgumentException::class, 'Shard 4/3 does not exist.');
    });
});

describe('changes', function (): void {
    it('finds the builders that are new or changed', function (): void {
        $before = <<<'PHP'
            final class Psr18
            {
                #[Builds(ClientInterface::class, package: 'a/a', constraint: '^1.0')]
                public static function a(): ClientInterface
                {
                    return new A();
                }

                #[Builds(ClientInterface::class, package: 'b/b', constraint: '^1.0')]
                public static function b(): ClientInterface
                {
                    return new B();
                }
            }
            PHP;
        $after = str_replace(["'^1.0')]\n    public static function b", 'return new A();'], ["'^1.0 || ^2.0')]\n    public static function b", 'return new A();'], $before)
            . "\n    #[Builds(ClientInterface::class, package: 'c/c', constraint: '^1.0')]\n    public static function c(): ClientInterface\n    {\n        return new C();\n    }\n";

        expect(Changes::builders($before, $after, 'X\\Psr18'))->toBe(['X\\Psr18::b', 'X\\Psr18::c'])
            ->and(Changes::builders('', $before, 'X\\Psr18'))->toBe(['X\\Psr18::a', 'X\\Psr18::b'])
            ->and(Changes::builders($before, $before, 'X\\Psr18'))->toBe([]);
    });
});

describe('runner', function (): void {
    beforeEach(function (): void {
        $this->work = sys_get_temp_dir() . '/psr-discovery-matrix-' . bin2hex(random_bytes(4));
    });

    afterEach(function (): void {
        exec('rm -rf ' . escapeshellarg($this->work));
    });

    it('installs the lowest release of the term next to the local engine and probes every builder', function (): void {
        $calls = [];
        $runner = new Runner('/repo', $this->work, scripted($calls, [['probe.php', 0, '{"version":"1.0.3"}']]), 'php', 'composer');
        $result = $runner->run(cell(engine: true));
        $manifest = json_decode((string) file_get_contents($this->work . '/fixture-both-1-0-lowest/composer.json'), true);

        expect($result->status)->toBe(Status::Passed)
            ->and($result->version)->toBe('1.0.3')
            ->and($result->override)->toBeFalse()
            ->and($calls[0])->toBe('composer update --no-interaction --no-progress --prefer-stable --prefer-lowest')
            ->and($calls[1])->toStartWith('php /repo/tools/matrix/probe.php ' . $this->work . '/fixture-both-1-0-lowest/vendor/autoload.php ')
            ->and($manifest['require'])->toBe(['php' => '>=8.5', 'psr-discovery/discovery' => '2.x-dev', 'fixture/both' => '^1.0', 'psr/log' => '>=1.0', 'nyholm/psr7' => '^1.0'])
            ->and($manifest['repositories'][0])->toBe(['type' => 'path', 'url' => '/repo/packages/discovery', 'options' => ['symlink' => true, 'versions' => ['psr-discovery/discovery' => '2.x-dev']]])
            ->and($manifest['config'])->toBe(['allow-plugins' => false, 'policy' => ['advisories' => ['block' => false]], 'sort-packages' => true]);
    });

    it('resolves the highest release without the PSR-17 helper when no builder needs the engine', function (): void {
        $calls = [];
        $runner = new Runner('/repo', $this->work, scripted($calls, [['probe.php', 0, '{"version":"1.9.0"}']]), 'php', 'composer');
        $runner->run(cell(lowest: false));
        $manifest = json_decode((string) file_get_contents($this->work . '/fixture-both-1-0-highest/composer.json'), true);

        expect($calls[0])->toBe('composer update --no-interaction --no-progress --prefer-stable')
            ->and($manifest['require'])->not->toHaveKey('nyholm/psr7');
    });

    it('retries without the PHP upper bound and reports a cell that only installs that way', function (): void {
        $calls = [];
        $runner = new Runner('/repo', $this->work, scripted($calls, [
            ['--prefer-lowest', 2, 'requires php <8.4'],
            ['probe.php', 0, '{"version":"1.0.0"}'],
        ]), 'php', 'composer');
        $result = $runner->run(cell());

        expect($calls[1])->toBe('composer update --no-interaction --no-progress --prefer-stable --prefer-lowest --ignore-platform-req=php+')
            ->and($result->status)->toBe(Status::Passed)
            ->and($result->override)->toBeTrue();
    });

    it('reports a cell that resolves with no installable set', function (): void {
        $calls = [];
        $runner = new Runner('/repo', $this->work, scripted($calls, [
            ['--prefer-lowest', 2, 'first'],
            ['--prefer-lowest', 2, "Problem 1\n  - Root composer.json requires fixture/both ^1.0 -> satisfiable by fixture/both[1.0.0].\n  - fixture/both 1.0.0 requires psr/log ^1.0\n\nUse the option --with-all-dependencies"],
        ]), 'php', 'composer');
        $result = $runner->run(cell());

        expect($result->status)->toBe(Status::Unresolvable)
            ->and($result->detail)->toBe('Root composer.json requires fixture/both ^1.0 -> satisfiable by fixture/both[1.0.0]. fixture/both 1.0.0 requires psr/log ^1.0')
            ->and($calls)->toHaveCount(2);
    });

    it('fails a cell whose builder fails, unless it only installs by ignoring the PHP bound', function (): void {
        $calls = [];
        $failed = new Runner('/repo', $this->work, scripted($calls, [['probe.php', 1, "noise\n{\"error\":\"Class Fixture\\\\Both not found\"}"]]), 'php', 'composer')->run(cell());
        $unsupported = new Runner('/repo', $this->work . '-b', scripted($calls, [
            ['--prefer-lowest', 2, 'requires php <8.4'],
            ['probe.php', 1, 'Fatal error: Uncaught Error'],
        ]), 'php', 'composer')->run(cell());
        exec('rm -rf ' . escapeshellarg($this->work . '-b'));

        expect($failed->status)->toBe(Status::Failed)
            ->and($failed->detail)->toBe('Class Fixture\\Both not found')
            ->and($unsupported->status)->toBe(Status::Unsupported)
            ->and($unsupported->detail)->toBe('Uncaught Error');
    });
});

describe('fatal errors', function (): void {
    beforeEach(function (): void {
        $this->work = sys_get_temp_dir() . '/psr-discovery-matrix-' . bin2hex(random_bytes(4));
    });

    afterEach(function (): void {
        exec('rm -rf ' . escapeshellarg($this->work));
    });

    it('fails a cell that crashes after building, with the fatal error as the detail', function (): void {
        $calls = [];
        $output = "{\"version\":\"5.4.0\"}\nPHP Fatal error:  Uncaught TypeError: curl_multi_setopt(): boom in /x/CurlClientState.php:57\nStack trace:\n#0 {main}\n  thrown in /x/CurlClientState.php on line 57";
        $result = new Runner('/repo', $this->work, scripted($calls, [['probe.php', 255, $output]]), 'php', 'composer')->run(cell());

        expect($result->status)->toBe(Status::Failed)
            ->and($result->detail)->toBe('Uncaught TypeError: curl_multi_setopt(): boom in /x/CurlClientState.php:57');
    });
});

describe('details', function (): void {
    beforeEach(function (): void {
        $this->work = sys_get_temp_dir() . '/psr-discovery-matrix-' . bin2hex(random_bytes(4));
    });

    afterEach(function (): void {
        exec('rm -rf ' . escapeshellarg($this->work));
    });

    it('falls back to the last line of output when Composer or PHP explain nothing more', function (): void {
        $calls = [];
        $unresolvable = new Runner('/repo', $this->work, scripted($calls, [
            ['--prefer-lowest', 2, 'first'],
            ['--prefer-lowest', 1, "Loading repositories\nThe connection timed out\n\n"],
        ]), 'php', 'composer')->run(cell());
        $failed = new Runner('/repo', $this->work, scripted($calls, [['probe.php', 139, "Segmentation fault\n"]]), 'php', 'composer')->run(cell());

        expect($unresolvable->detail)->toBe('The connection timed out')
            ->and($failed->detail)->toBe('Segmentation fault');
    });
});

describe('report', function (): void {
    it('lists failures first and counts every status', function (): void {
        $results = [
            new Result(cell(), Status::Passed, '1.0.0'),
            new Result(cell(lowest: false), Status::Failed, '1.4.0', detail: 'Boom | bang'),
            new Result(cell(), Status::Unresolvable, detail: 'no set'),
            new Result(cell(lowest: false), Status::Passed, '1.4.0', override: true),
        ];
        $report = new Report($results);

        expect($report->failed())->toBeTrue()
            ->and(new Report([$results[0], $results[2]])->failed())->toBeFalse()
            ->and($report->markdown())->toBe(<<<'MD'
                ## Install matrix

                2 passed, 1 failed, 1 unresolvable, 0 unsupported (1 only by ignoring the PHP upper bound).

                | Cell | Status | Installed | Detail |
                | --- | --- | --- | --- |
                | fixture/both ^1.0 highest | failed | 1.4.0 | Boom \| bang |
                | fixture/both ^1.0 lowest | unresolvable |  | no set |
                | fixture/both ^1.0 lowest | passed | 1.0.0 |  |
                | fixture/both ^1.0 highest | passed | 1.4.0 | PHP upper bound ignored |

                MD);
    });
});
