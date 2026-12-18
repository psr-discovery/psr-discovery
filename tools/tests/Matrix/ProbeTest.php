<?php

declare(strict_types=1);

use PsrDiscovery\Tests\Fixtures\Builders;
use PsrDiscovery\Tests\Fixtures\Farewell;
use PsrDiscovery\Tests\Fixtures\Greeter;

function probe(array $builds): array
{
    $root = dirname(__DIR__, 3);
    $input = json_encode(['package' => 'composer/semver', 'builds' => $builds], JSON_THROW_ON_ERROR);
    exec(implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, "{$root}/tools/matrix/probe.php", "{$root}/vendor/autoload.php", $input])) . ' 2>&1', $output, $code);

    return [$code, json_decode((string) end($output), true)];
}

it('builds every builder of the cell and reports the installed version', function (): void {
    [$code, $report] = probe([
        Builders::class . '::english' => ['interfaces' => [Greeter::class], 'testing' => false],
        Builders::class . '::polite' => ['interfaces' => [Greeter::class, Farewell::class], 'testing' => false],
    ]);

    expect($code)->toBe(0)
        ->and($report)->toBe(['version' => Composer\InstalledVersions::getPrettyVersion('composer/semver')]);
});

it('fails with the builder and the exception that stopped it', function (): void {
    [$code, $report] = probe([Builders::class . '::broken' => ['interfaces' => [Greeter::class], 'testing' => false]]);

    expect($code)->toBe(1)
        ->and($report)->toBe(['error' => Builders::class . '::broken threw RuntimeException: The greeter is broken.']);
});

it('fails when a builder returns something that is not every interface it claims', function (): void {
    [$code, $report] = probe([Builders::class . '::english' => ['interfaces' => [Greeter::class, Farewell::class], 'testing' => false]]);

    expect($code)->toBe(1)
        ->and($report)->toBe(['error' => Builders::class . '::english returned PsrDiscovery\\Tests\\Fixtures\\EnglishGreeter, which is not ' . Farewell::class . '.']);
});
