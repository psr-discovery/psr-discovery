<?php

declare(strict_types=1);

use PsrDiscovery\Tools\Registry\Command;
use PsrDiscovery\Tools\Registry\Generator;
use PsrDiscovery\Tools\Registry\InvalidProvider;
use PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;
use PsrDiscovery\Tools\Tests\Fixtures\Providers\Valid\Alpha;
use PsrDiscovery\Tools\Tests\Fixtures\Providers\Valid\Beta;

function caret(string $from, string $to): array
{
    return ["{$from}.0.0-dev", '>=', "{$to}.0.0.0-dev", '<'];
}

it('finds the provider classes of a directory in file name order', function (): void {
    expect(Generator::scan(dirname(__DIR__) . '/Fixtures/Providers/Valid', 'PsrDiscovery\\Tools\\Tests\\Fixtures\\Providers\\Valid'))
        ->toBe([Alpha::class, Beta::class]);
});

it('lists the builders of each interface in declaration order, with parsed bounds', function (): void {
    $both = ['package' => 'fixture/both', 'constraint' => '^1.0 || ^3.2', 'build' => Alpha::class . '::both', 'testing' => false, 'bounds' => [caret('1.0', '2'), caret('3.2', '4')]];

    expect(new Generator([Alpha::class, Beta::class])->registry())->toBe([
        'builds' => [
            'Fixture\\Speaker' => [
                ['package' => 'fixture/mock', 'constraint' => '^1.0', 'build' => Alpha::class . '::mock', 'testing' => true, 'bounds' => [caret('1.0', '2')]],
                $both,
                ['package' => 'fixture/beta', 'constraint' => '>=2.1 <2.5', 'build' => Beta::class . '::beta', 'testing' => false, 'bounds' => [['2.1.0.0-dev', '>=', '2.5.0.0-dev', '<']], 'with' => ['fixture/framework', 'fixture/runtime']],
            ],
            'Fixture\\Listener' => [$both],
        ],
        'hints' => [
            'Fixture\\Speaker' => [['package' => 'fixture/configured', 'constraint' => '^2.0', 'bounds' => [caret('2.0', '3')]]],
        ],
    ]);
});

it('renders the registry as a class of constants', function (): void {
    $generator = new Generator([Alpha::class, Beta::class]);
    $path = sys_get_temp_dir() . '/psr-discovery-registry-' . bin2hex(random_bytes(4)) . '.php';
    file_put_contents($path, $generator->render('PsrDiscovery\\Tools\\Tests\\Rendered', 'Registry'));
    require $path;
    unlink($path);

    expect(PsrDiscovery\Tools\Tests\Rendered\Registry::BUILDS)->toBe($generator->registry()['builds'])
        ->and(PsrDiscovery\Tools\Tests\Rendered\Registry::HINTS)->toBe($generator->registry()['hints']);
});

it('renders a registry without hints', function (): void {
    $path = sys_get_temp_dir() . '/psr-discovery-registry-' . bin2hex(random_bytes(4)) . '.php';
    file_put_contents($path, new Generator([Beta::class])->render('PsrDiscovery\\Tools\\Tests\\Unhinted', 'Registry'));
    require $path;
    unlink($path);

    expect(PsrDiscovery\Tools\Tests\Unhinted\Registry::HINTS)->toBe([])
        ->and(PsrDiscovery\Tools\Tests\Unhinted\Registry::BUILDS)->toHaveKey('Fixture\\Speaker');
});

it('rejects an invalid provider', function (string $class, string $message): void {
    expect(fn(): array => new Generator([$class])->registry())->toThrow(InvalidProvider::class, $message);
})->with([
    'an instance method' => [Invalid\NotStatic::class, Invalid\NotStatic::class . '::speaker() must be public and static.'],
    'a private method' => [Invalid\Hidden::class, Invalid\Hidden::class . '::speaker() must be public and static.'],
    'another return type' => [Invalid\WrongReturn::class, Invalid\WrongReturn::class . '::speaker() must return Fixture\\Speaker; it declares Fixture\\Listener.'],
    'a partial return type' => [Invalid\PartialReturn::class, Invalid\PartialReturn::class . '::speaker() must return Fixture\\Speaker&Fixture\\Listener; it declares Fixture\\Speaker.'],
    'no return type' => [Invalid\MissingReturn::class, Invalid\MissingReturn::class . '::speaker() must return Fixture\\Speaker; it declares nothing.'],
    'a union return type' => [Invalid\UnionReturn::class, Invalid\UnionReturn::class . '::speaker() must return Fixture\\Speaker; it declares Fixture\\Speaker|Fixture\\Listener.'],
    'another parameter' => [Invalid\WrongParameter::class, Invalid\WrongParameter::class . '::speaker() may take only one parameter, of type PsrDiscovery\\Discovery.'],
    'two parameters' => [Invalid\TwoParameters::class, Invalid\TwoParameters::class . '::speaker() may take only one parameter, of type PsrDiscovery\\Discovery.'],
    'a branch constraint' => [Invalid\BranchConstraint::class, Invalid\BranchConstraint::class . '::speaker(): the constraint "dev-main || ^1.0" matches branches; use version ranges only.'],
    'a wildcard constraint' => [Invalid\AnyConstraint::class, Invalid\AnyConstraint::class . '::speaker(): the constraint "*" matches branches; use version ranges only.'],
    'an invalid constraint' => [Invalid\BadConstraint::class, Invalid\BadConstraint::class . '::speaker(): the constraint "not a constraint" is not valid.'],
    'a companion that is no package name' => [Invalid\BadCompanion::class, Invalid\BadCompanion::class . '::speaker(): "Not A Package" is not a package name.'],
    'its own package as a companion' => [Invalid\OwnCompanion::class, Invalid\OwnCompanion::class . '::speaker(): fixture/a cannot be its own companion.'],
    'a companion named twice' => [Invalid\RepeatedCompanion::class, Invalid\RepeatedCompanion::class . '::speaker(): "fixture/framework" is named twice.'],
    'a missing class' => ['Fixture\\Missing', 'Fixture\\Missing is not a class.'],
    'no interfaces' => [Invalid\NoInterfaces::class, Invalid\NoInterfaces::class . '::speaker() must build at least one interface.'],
    'a branch hint' => [Invalid\BadHint::class, Invalid\BadHint::class . ': the constraint "dev-main" matches branches; use version ranges only.'],
]);

describe('command', function (): void {
    beforeEach(function (): void {
        $this->path = sys_get_temp_dir() . '/psr-discovery-registry-' . bin2hex(random_bytes(4)) . '/Registry.php';
        $this->command = new Command($this->path, new Generator([Alpha::class, Beta::class]), 'PsrDiscovery\\Tools\\Tests\\Written', 'Registry');
    });

    afterEach(function (): void {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    });

    it('writes the registry file and reports what it holds', function (): void {
        expect($this->command->write())->toBe("Wrote {$this->path}: 3 builders of 2 interfaces, 1 hint.")
            ->and(file_get_contents($this->path))->toBe(new Generator([Alpha::class, Beta::class])->render('PsrDiscovery\\Tools\\Tests\\Written', 'Registry'));
    });

    it('reports a missing or stale registry file and an up-to-date one', function (): void {
        expect($this->command->check())->toBeFalse();

        $this->command->write();

        expect($this->command->check())->toBeTrue();

        file_put_contents($this->path, '<?php');

        expect($this->command->check())->toBeFalse();
    });
});

it('keeps the committed registry up to date', function (): void {
    $root = dirname(__DIR__, 3);
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tools/bin/registry') . ' --check 2>&1', $output, $code);

    expect(implode("\n", $output))->toBe('packages/discovery/src/Internal/Registry.php is up to date.')
        ->and($code)->toBe(0);
});
