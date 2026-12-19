<?php

declare(strict_types=1);

use PsrDiscovery\Internal\Registry;
use PsrDiscovery\Tools\Integration\Suite;
use PsrDiscovery\Tools\Outdated\Outdated;
use PsrDiscovery\Tools\Outdated\Packagist;
use PsrDiscovery\Tools\Outdated\Range;
use PsrDiscovery\Tools\Outdated\Ranges;
use PsrDiscovery\Tools\Outdated\Report;

/**
 * @param array<string, array{0: list<string>, 1?: bool|string}|string|null> $packages
 * @param list<string> $asked
 */
function outdatedPackagist(array $packages, array &$asked = []): Packagist
{
    return new Packagist(static function (string $package) use ($packages, &$asked): ?string {
        $asked[] = $package;
        $entry = $packages[$package] ?? null;

        if (null === $entry || is_string($entry)) {
            return $entry;
        }

        $releases = array_map(static fn(string $version): array => ['version' => $version], $entry[0]);

        if (false !== ($entry[1] ?? false)) {
            $releases[0]['abandoned'] = $entry[1];
        }

        return json_encode(['packages' => [$package => $releases]], JSON_THROW_ON_ERROR);
    });
}

/**
 * @param list<Range> $ranges
 *
 * @return list<array{string, string, list<string>}>
 */
function outdatedRows(array $ranges): array
{
    return array_map(static fn(Range $range): array => [$range->owner, $range->package, $range->constraints], $ranges);
}

describe('ranges', function (): void {
    beforeEach(function (): void {
        $this->directory = sys_get_temp_dir() . '/psr-discovery-outdated-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    });

    afterEach(function (): void {
        exec('rm -rf ' . escapeshellarg($this->directory));
    });

    it('names the shortcut of a registry entry and joins the constraints one shortcut has for a package', function (): void {
        $ranges = Ranges::registry([
            [
                'Psr\\Log\\LoggerInterface' => [['package' => 'fixture/log', 'constraint' => '^1.0']],
                'Psr\\Clock\\ClockInterface' => [['package' => 'fixture/clock', 'constraint' => '^2.0 || ^3.0']],
            ],
            [
                'Psr\\Log\\LoggerInterface' => [['package' => 'fixture/log', 'constraint' => '^2.0'], ['package' => 'fixture/other', 'constraint' => '^1.0']],
                'Psr\\Clock\\ClockInterface' => [['package' => 'fixture/clock', 'constraint' => '^2.0 || ^3.0']],
                'Fixture\\Speaker' => [['package' => 'fixture/log', 'constraint' => '^1.0']],
            ],
        ], ['clock' => 'Psr\\Clock\\ClockInterface', 'logger' => 'Psr\\Log\\LoggerInterface']);

        expect(outdatedRows($ranges))->toBe([
            ['logger()', 'fixture/log', ['^1.0', '^2.0']],
            ['clock()', 'fixture/clock', ['^2.0 || ^3.0']],
            ['logger()', 'fixture/other', ['^1.0']],
            ['Fixture\\Speaker', 'fixture/log', ['^1.0']],
        ]);
    });

    it('reads the built-in registry, where every interface has a shortcut', function (): void {
        $ranges = Ranges::registry([Registry::BUILDS, Registry::HINTS], Suite::interfaces());
        $shortcuts = array_map(static fn(string $method): string => "{$method}()", array_keys(Suite::interfaces()));

        expect(array_values(array_diff(array_map(static fn(Range $range): string => $range->owner, $ranges), $shortcuts)))->toBe([])
            ->and(array_filter($ranges, static fn(Range $range): bool => 'httpClient()' === $range->owner && 'guzzlehttp/guzzle' === $range->package))->toHaveCount(1);
    });

    it('follows the framework of each scenario', function (): void {
        $ranges = Ranges::scenarios(['drupal' => ['drupal/core' => ['^10.6', '^11.0']], 'http' => ['guzzlehttp/guzzle' => ['^7.0 || ^8.0'], 'symfony/http-client' => ['*']]]);

        expect(outdatedRows($ranges))->toBe([
            ['scenario drupal', 'drupal/core', ['^10.6', '^11.0']],
            ['scenario http', 'guzzlehttp/guzzle', ['^7.0 || ^8.0']],
            ['scenario http', 'symfony/http-client', ['*']],
        ]);
    });

    it('follows the packages a manifest requires, and not the platform or a sibling', function (): void {
        file_put_contents("{$this->directory}/bridge.json", json_encode(['name' => 'psr-discovery/bridge', 'require' => [
            'php' => '^8.5',
            'ext-json' => '*',
            'composer-runtime-api' => '^2.2',
            'psr-discovery/discovery' => '^2.0',
            'psr/container' => '^1.1 || ^2.0',
            'fixture/framework' => '^5.0',
        ]], JSON_THROW_ON_ERROR));
        file_put_contents("{$this->directory}/plain.json", json_encode(['name' => 'psr-discovery/plain'], JSON_THROW_ON_ERROR));

        expect(outdatedRows(Ranges::manifests(["{$this->directory}/bridge.json", "{$this->directory}/plain.json"])))->toBe([
            ['psr-discovery/bridge', 'psr/container', ['^1.1 || ^2.0']],
            ['psr-discovery/bridge', 'fixture/framework', ['^5.0']],
        ]);
    });

    it('reads the manifests of this repository', function (): void {
        $files = glob(dirname(__DIR__, 3) . '/packages/*/composer.json');
        $rows = array_map(static fn(Range $range): string => "{$range->owner}: {$range->package}", Ranges::manifests(false === $files ? [] : $files));

        expect($rows)->toContain('psr-discovery/discovery: psr/container', 'psr-discovery/drupal: drupal/core', 'psr-discovery/cakephp: cakephp/core');
    });

    it('refuses a file that is not a package manifest', function (string $content): void {
        file_put_contents("{$this->directory}/composer.json", $content);

        expect(fn(): array => Ranges::manifests(["{$this->directory}/composer.json"]))->toThrow(InvalidArgumentException::class, "{$this->directory}/composer.json is not a package manifest.");
    })->with([
        'not JSON' => ['{'],
        'a list' => ['[]'],
        'a name that is no string' => ['{"name": 1}'],
        'a require that is no map' => ['{"name": "fixture/package", "require": "fixture/other"}'],
        'a constraint that is no string' => ['{"name": "fixture/package", "require": {"fixture/other": 1}}'],
    ]);
});

describe('packagist', function (): void {
    it('finds the newest stable release', function (): void {
        $release = outdatedPackagist(['fixture/log' => [['1.0.0', 'v2.10.0', '3.0.0-beta1', '2.9.1']]])->release('fixture/log');

        expect($release->published)->toBeTrue()
            ->and($release->newest)->toBe('v2.10.0')
            ->and($release->abandoned)->toBeFalse();
    });

    it('has no newest release for a package without a stable one', function (): void {
        $release = outdatedPackagist(['fixture/log' => [['1.0.0-rc1', '1.0.0-beta2']]])->release('fixture/log');

        expect($release->published)->toBeTrue()->and($release->newest)->toBeNull();
    });

    it('knows a package Packagist does not have', function (): void {
        $release = outdatedPackagist([])->release('fixture/gone');

        expect($release->published)->toBeFalse()->and($release->newest)->toBeNull()->and($release->abandoned)->toBeFalse();
    });

    it('knows an abandoned package and what replaces it', function (): void {
        $packagist = outdatedPackagist(['fixture/old' => [['1.0.0'], true], 'fixture/older' => [['2.0.0', '1.0.0'], 'fixture/new'], 'fixture/blank' => [['1.0.0'], '']]);

        expect($packagist->release('fixture/old')->abandoned)->toBeTrue()
            ->and($packagist->release('fixture/older')->abandoned)->toBe('fixture/new')
            ->and($packagist->release('fixture/blank')->abandoned)->toBeTrue();
    });

    it('asks once for each package', function (): void {
        $asked = [];
        $packagist = outdatedPackagist(['fixture/log' => [['1.0.0']]], $asked);
        $packagist->release('fixture/log');
        $packagist->release('fixture/gone');
        $packagist->release('fixture/log');
        $packagist->release('fixture/gone');

        expect($asked)->toBe(['fixture/log', 'fixture/gone'])->and($packagist->checked())->toBe(2);
    });

    it('refuses an answer it cannot read', function (string $body): void {
        expect(fn(): object => outdatedPackagist(['fixture/log' => $body])->release('fixture/log'))->toThrow(RuntimeException::class, 'The answer of Packagist for fixture/log could not be read.');
    })->with([
        'not JSON' => ['<html>'],
        'no packages' => ['{"minified": "composer/2.0"}'],
        'another package' => ['{"packages": {"fixture/other": []}}'],
        'releases that are no list' => ['{"packages": {"fixture/log": {"1.0.0": {"version": "1.0.0"}}}}'],
        'a release that is no map' => ['{"packages": {"fixture/log": ["1.0.0"]}}'],
        'a release without a version' => ['{"packages": {"fixture/log": [{"name": "fixture/log"}]}}'],
    ]);
});

describe('outdated', function (): void {
    it('reports a newest release that no constraint of a range allows', function (): void {
        $report = Outdated::check([
            new Range('httpClient()', 'fixture/client', ['^2.2 || ^3.0']),
            new Range('scenario fixture', 'fixture/framework', ['^1.0', '^2.0']),
            new Range('logger()', 'fixture/log', ['^1.0', '^2.0']),
        ], outdatedPackagist(['fixture/client' => [['4.0.1', '3.2.0']], 'fixture/framework' => [['3.0.0']], 'fixture/log' => [['2.4.0']]]), [], []);

        expect($report->findings)->toBe([
            'fixture/client 4.0.1 is outside ^2.2 || ^3.0 (httpClient())',
            'fixture/framework 3.0.0 is outside ^1.0, ^2.0 (scenario fixture)',
        ])->and($report->checked)->toBe(3)->and($report->failed())->toBeTrue();
    });

    it('names every owner of a finding once', function (): void {
        $report = Outdated::check([
            new Range('httpStreamFactory()', 'fixture/psr7', ['^1.0']),
            new Range('httpRequestFactory()', 'fixture/psr7', ['^1.0']),
            new Range('httpRequestFactory()', 'fixture/psr7', ['^1.0']),
            new Range('psr-discovery/bridge', 'fixture/psr7', ['^1.0 || ^1.5']),
        ], outdatedPackagist(['fixture/psr7' => [['2.0.0']]]), [], []);

        expect($report->findings)->toBe([
            'fixture/psr7 2.0.0 is outside ^1.0 (httpStreamFactory(), httpRequestFactory())',
            'fixture/psr7 2.0.0 is outside ^1.0 || ^1.5 (psr-discovery/bridge)',
        ])->and($report->checked)->toBe(1);
    });

    it('reports a package Packagist does not have', function (): void {
        $report = Outdated::check([new Range('logger()', 'fixture/gone', ['^1.0'])], outdatedPackagist([]), [], []);

        expect($report->findings)->toBe(['fixture/gone is not on Packagist (logger())']);
    });

    it('reports nothing for a range that allows the newest release, or for a package without a stable one', function (): void {
        $report = Outdated::check([
            new Range('logger()', 'fixture/log', ['^1.0', '^2.0']),
            new Range('clock()', 'fixture/clock', ['^1.0']),
        ], outdatedPackagist(['fixture/log' => [['2.4.0', '1.0.0']], 'fixture/clock' => [['2.0.0-beta1']]]), [], []);

        expect($report->findings)->toBe([])->and($report->failed())->toBeFalse();
    });

    it('reports an abandoned package and what replaces it', function (): void {
        $report = Outdated::check([
            new Range('logger()', 'fixture/old', ['^1.0']),
            new Range('cache()', 'fixture/older', ['^1.0']),
            new Range('simpleCache()', 'fixture/older', ['^1.0']),
        ], outdatedPackagist(['fixture/old' => [['1.0.0'], true], 'fixture/older' => [['2.0.0', '1.0.0'], 'fixture/new']]), [], []);

        expect($report->findings)->toBe([
            'fixture/old is abandoned on Packagist (logger())',
            'fixture/older 2.0.0 is outside ^1.0 (cache(), simpleCache())',
            'fixture/older is abandoned on Packagist in favour of fixture/new (cache(), simpleCache())',
        ]);
    });

    it('leaves out what was accepted', function (): void {
        $report = Outdated::check([
            new Range('httpClient()', 'fixture/client', ['^3.0']),
            new Range('scenario fixture', 'fixture/client', ['^3.0']),
            new Range('logger()', 'fixture/gone', ['^1.0']),
            new Range('logger()', 'fixture/old', ['^1.0']),
        ], outdatedPackagist(['fixture/client' => [['4.0.1']], 'fixture/old' => [['1.0.0'], true]]), ['httpClient(): fixture/client', 'logger(): fixture/gone'], ['fixture/old']);

        expect($report->findings)->toBe(['fixture/client 4.0.1 is outside ^3.0 (scenario fixture)']);
    });

    it('reports an accepted entry that is no longer needed', function (): void {
        $report = Outdated::check([
            new Range('httpClient()', 'fixture/client', ['^3.0 || ^4.0']),
            new Range('logger()', 'fixture/log', ['^1.0']),
        ], outdatedPackagist(['fixture/client' => [['4.0.1']], 'fixture/log' => [['1.0.0']]]), ['httpClient(): fixture/client', 'cache(): fixture/removed'], ['fixture/log']);

        expect($report->findings)->toBe([
            'cache(): fixture/removed is accepted as outside its range, and is not',
            'fixture/log is accepted as abandoned, and is not',
            'httpClient(): fixture/client is accepted as outside its range, and is not',
        ]);
    });
});

describe('report', function (): void {
    it('lists what was found', function (): void {
        $report = new Report(3, ['fixture/client 4.0.1 is outside ^3.0 (httpClient())', 'fixture/old is abandoned on Packagist (logger())']);

        expect($report->markdown())->toBe("## Outdated\n\n3 packages checked.\n\n- fixture/client 4.0.1 is outside ^3.0 (httpClient())\n- fixture/old is abandoned on Packagist (logger())\n")
            ->and($report->failed())->toBeTrue();
    });

    it('says so when nothing was found', function (): void {
        $report = new Report(3, []);

        expect($report->markdown())->toBe("## Outdated\n\n3 packages checked. Every range allows the newest release, and no package is abandoned.\n")
            ->and($report->failed())->toBeFalse();
    });
});
