<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use PsrDiscovery\Tools\Integration\Process;
use PsrDiscovery\Tools\Integration\Suite;

/**
 * @param array<string, mixed> $input
 *
 * @return array{int, array<string, mixed>|null, string, string}
 */
function integrationCheck(array $input = [], ?string $manifest = null): array
{
    $root = dirname(__DIR__, 3);
    $directory = sys_get_temp_dir() . '/psr-discovery-check-' . bin2hex(random_bytes(4));
    mkdir($directory);

    if (null !== $manifest) {
        file_put_contents("{$directory}/composer.json", $manifest);
    }

    file_put_contents("{$directory}/input.json", json_encode([
        'app' => null,
        'bootstrap' => null,
        'interfaces' => Suite::interfaces(),
        'packages' => "{$root}/packages",
        'project' => $directory,
        'require' => [],
        'skip' => [],
        ...$input,
    ], JSON_THROW_ON_ERROR));
    [$code, $output] = Process::run([PHP_BINARY, "{$root}/integration/runtime/check.php", "{$root}/vendor/autoload.php", "{$directory}/input.json", "{$directory}/output.json"], $directory, [], 60);
    $report = is_file("{$directory}/output.json") ? json_decode((string) file_get_contents("{$directory}/output.json"), true) : null;
    $handled = is_file("{$directory}/output.json.handled") ? (string) file_get_contents("{$directory}/output.json.handled") : '';
    exec('rm -rf ' . escapeshellarg($directory));

    return [$code, $report, $output, $handled];
}

/**
 * @param array<string, mixed>|null $report
 *
 * @return array<string, array{bool|null, string}>
 */
function integrationChecks(?array $report): array
{
    $checks = [];

    foreach ($report['checks'] ?? [] as $check) {
        $checks[$check['name']] = [$check['passed'], $check['detail']];
    }

    return $checks;
}

function integrationFixture(string $name): string
{
    return dirname(__DIR__) . "/Fixtures/Integration/{$name}";
}

it('names where each interface comes from, uses what it found and reports the installed versions', function (): void {
    [$code, $report, $output] = integrationCheck(['bootstrap' => integrationFixture('attach.php'), 'require' => ['guzzlehttp/guzzle', 'fixture/missing'], 'skip' => ['httpUriFactory' => 'Left alone on purpose.']]);
    $checks = integrationChecks($report);

    expect($code)->toBe(0, $output)
        ->and(array_keys($report['discovered']))->toBe(array_keys(Suite::interfaces()))
        ->and($report['discovered']['logger'])->toBe('Psr\\Log\\NullLogger from the container')
        ->and($report['discovered']['httpClient'])->toBe('GuzzleHttp\\Client from guzzlehttp/guzzle')
        ->and($report['discovered']['httpStreamFactory'])->toBe('GuzzleHttp\\Psr7\\HttpFactory from guzzlehttp/psr7')
        ->and($report['discovered']['eventDispatcher'])->toBeNull()
        ->and($report['versions'])->toBe(['guzzlehttp/guzzle' => InstalledVersions::getPrettyVersion('guzzlehttp/guzzle')])
        ->and($report['suggested'])->toBe(['cache' => 'cache/array-adapter', 'container' => null, 'eventDispatcher' => null, 'simpleCache' => 'cache/array-adapter'])
        ->and(array_filter($checks, static fn(array $check): bool => false === $check[0]))->toBe([])
        ->and($checks['the bootstrap runs'])->toBe([true, ''])
        ->and($checks['vendor/bin/psr-discovery boots the application and explains what it gets'])->toBe([true, ''])
        ->and($checks['psr-discovery/discovery is installed from this repository'])->toBe([true, ''])
        ->and($checks['psr-discovery/http is installed from this repository'])->toBe([true, ''])
        ->and($checks)->not->toHaveKey('psr-discovery/psr-discovery is installed from this repository')
        ->and($checks['Discover::logger() returns what explain() names'])->toBe([true, ''])
        ->and($checks['Discover::eventDispatcher() returns what explain() names'])->toBe([true, ''])
        ->and($checks['logger writes a record'])->toBe([true, ''])
        ->and($checks['httpClient sends a request'])->toBe([true, ''])
        ->and($checks['httpStreamFactory creates streams'])->toBe([true, ''])
        ->and($checks['httpUploadedFileFactory creates an uploaded file'])->toBe([true, ''])
        ->and($checks['vendor/bin/psr-discovery explains what the packages provide'])->toBe([true, ''])
        ->and($checks['httpUriFactory is exercised'])->toBe([null, 'Left alone on purpose.'])
        ->and($checks)->not->toHaveKey('httpUriFactory creates a URI')
        ->and($checks['the packages raise no deprecation'])->toBe([true, ''])
        ->and($checks['the packages raise no warning'])->toBe([true, ''])
        ->and($checks)->not->toHaveKey('the app runs');
});

it('sends a request without a body when no stream factory was discovered, and none without a request factory', function (): void {
    $interfaces = Suite::interfaces();
    [, $bodiless] = integrationCheck(['interfaces' => ['httpClient' => $interfaces['httpClient'], 'httpRequestFactory' => $interfaces['httpRequestFactory']]]);
    [, $alone] = integrationCheck(['interfaces' => ['httpClient' => $interfaces['httpClient'], 'httpUploadedFileFactory' => $interfaces['httpUploadedFileFactory']]]);

    expect(integrationChecks($bodiless)['httpClient sends a request'])->toBe([true, ''])
        ->and(integrationChecks($alone)['httpClient sends a request'])->toBe([null, 'no request factory was discovered to build it with'])
        ->and(integrationChecks($alone)['httpUploadedFileFactory creates an uploaded file'])->toBe([null, 'no stream factory was discovered to build its stream with']);
});

it('fails on a deprecation or a warning raised from the packages, and on a package installed from elsewhere', function (): void {
    [$code, $report, $output] = integrationCheck(['app' => integrationFixture('app.php'), 'packages' => integrationFixture('packages')]);
    $checks = integrationChecks($report);

    expect($code)->toBe(0, $output)
        ->and($checks['the packages raise no deprecation'])->toBe([false, 'widget/src/Old.php:5: Old is deprecated' . "\n" . 'widget/src/Old.php:6: Old is deprecated'])
        ->and($checks['the packages raise no warning'])->toBe([false, 'widget/src/Old.php:7: Old warns'])
        ->and($checks['psr-discovery/discovery is installed from this repository'][0])->toBeFalse()
        ->and($checks['psr-discovery/discovery is installed from this repository'][1])->toBe("it is installed from '" . dirname(__DIR__, 3) . "/packages/discovery'")
        ->and($checks['the app runs'])->toBe([true, ''])
        ->and($checks['the app sees the local server'])->toBe([true, ''])
        ->and($checks['the app gets what was discovered'])->toBe([true, ''])
        ->and($checks['the app can fail a check'])->toBe([false, 'on purpose'])
        ->and($output)->toContain('A warning of the application')
        ->and($output)->not->toContain('deprecat');
});

it('keeps recording under the error handler a framework installs, and leaves other errors to it', function (): void {
    [$code, $report, $output, $handled] = integrationCheck(['bootstrap' => integrationFixture('framework.php'), 'app' => integrationFixture('app.php'), 'packages' => integrationFixture('packages')]);
    $checks = integrationChecks($report);

    expect($code)->toBe(0, $output)
        ->and($checks['the packages raise no deprecation'][1])->toBe('widget/src/Old.php:5: Old is deprecated' . "\n" . 'widget/src/Old.php:6: Old is deprecated')
        ->and($checks['the packages raise no warning'][1])->toBe('widget/src/Old.php:7: Old warns')
        ->and($handled)->toBe("Old warns\nOld warns in silence\nA warning of the application\n")
        ->and($output)->not->toContain('A warning of the application');
});

it('fails what does not work, and a shortcut that returns something else than explain() names', function (): void {
    [$code, $report, $output] = integrationCheck(['bootstrap' => integrationFixture('faulty.php')]);
    $checks = integrationChecks($report);

    expect($code)->toBe(0, $output)
        ->and($report['discovered']['eventDispatcher'])->toBe('IntegrationFirstDispatcher from the container')
        ->and($checks['Discover::eventDispatcher() returns what explain() names'])->toBe([false, 'it returned IntegrationLaterDispatcher'])
        ->and($checks['eventDispatcher dispatches an event'])->toBe([false, 'dispatch() did not return the event it was given'])
        ->and($checks['clock tells the time'])->toBe([false, 'now() returned 2001-02-03T04:05:06+00:00'])
        ->and($checks['logger writes a record'])->toBe([false, 'RuntimeException: The log is full.'])
        ->and($checks['Discover::clock() returns what explain() names'])->toBe([true, '']);
});

it('fails a binary that has no line for a shortcut, and hands the application to the app', function (): void {
    [, $unknown] = integrationCheck(['interfaces' => ['logger' => 'Psr\\Log\\Missing']]);
    [, $booted] = integrationCheck(['bootstrap' => integrationFixture('booted.php'), 'app' => integrationFixture('application.php')]);

    expect(integrationChecks($unknown)['vendor/bin/psr-discovery explains what the packages provide'])->toBe([false, 'it has no line for logger'])
        ->and(integrationChecks($booted)['the app is given what the bootstrap returned'])->toBe([true, '']);
});

it('fails a binary that does not boot the application, or that fails with its bootstrap', function (): void {
    [, $outside] = integrationCheck(['bootstrap' => integrationFixture('attach.php')], '{"extra": {"psr-discovery": {"bootstrap": "boot.php"}}}');
    [, $twice] = integrationCheck(['bootstrap' => integrationFixture('once.php')]);
    $check = 'vendor/bin/psr-discovery boots the application and explains what it gets';

    expect(integrationChecks($outside)[$check])->toBe([false, 'it names nothing for logger, and the application gets Psr\\Log\\NullLogger'])
        ->and(integrationChecks($twice)['the bootstrap runs'])->toBe([true, ''])
        ->and(integrationChecks($twice)[$check][0])->toBeFalse()
        ->and(integrationChecks($twice)[$check][1])->toStartWith('it exited with 2: The bootstrap ')
        ->and(integrationChecks($twice)[$check][1])->toContain('failed with RuntimeException')
        ->and(integrationChecks($twice)[$check][1])->toContain('The application was booted before.');
});

it('fails the bootstrap or the app that throws, and goes on', function (): void {
    [$code, $report, $output] = integrationCheck(['bootstrap' => integrationFixture('broken.php'), 'app' => integrationFixture('throws.php')]);
    $checks = integrationChecks($report);

    expect($code)->toBe(0, $output)
        ->and($checks['the bootstrap runs'][0])->toBeFalse()
        ->and($checks['the bootstrap runs'][1])->toStartWith('RuntimeException: The framework does not boot in ')
        ->and($checks)->not->toHaveKey('vendor/bin/psr-discovery boots the application and explains what it gets')
        ->and($checks['the app runs'])->toBe([false, 'LogicException: The app stopped.'])
        ->and($report['discovered']['httpClient'])->toBe('GuzzleHttp\\Client from guzzlehttp/guzzle');
});

it('fails an interface whose lookup throws, and goes on to the next', function (): void {
    [$code, $report, $output] = integrationCheck(['bootstrap' => integrationFixture('hostile.php')]);
    $checks = integrationChecks($report);

    expect($code)->toBe(0, $output)
        ->and($report['discovered']['logger'])->toBe('(threw RuntimeException)')
        ->and($checks['logger is discovered without an exception'])->toBe([false, 'RuntimeException: The container is not ready.'])
        ->and($checks)->not->toHaveKey('Discover::logger() returns what explain() names')
        ->and($report['discovered']['simpleCache'])->toBeNull()
        ->and($checks['Discover::simpleCache() returns what explain() names'])->toBe([true, '']);
});

it('writes no report when it cannot start', function (): void {
    [$code, $report, $output] = integrationCheck(['bootstrap' => null, 'packages' => null]);

    expect($code)->not->toBe(0)
        ->and($report)->toBeNull()
        ->and($output)->toContain('realpath()');
});
