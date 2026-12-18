<?php

declare(strict_types=1);

use PsrDiscovery\Tools\Monorepo\Validator;
use PsrDiscovery\Tools\Monorepo\Violation;

function monorepoFixture(?Closure $mutate = null): string
{
    $root = sys_get_temp_dir() . '/psr-discovery-validator-' . bin2hex(random_bytes(6));
    $source = __DIR__ . '/../Fixtures/valid';
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    mkdir($root);

    foreach ($items as $item) {
        $target = $root . substr($item->getPathname(), strlen($source));
        $item->isDir() ? mkdir($target) : copy($item->getPathname(), $target);
    }

    $GLOBALS['psr-discovery-fixtures'][] = $root;

    if ($mutate instanceof Closure) {
        $mutate($root);
    }

    return $root;
}

function mutateJson(string $path, Closure $change): void
{
    $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    file_put_contents($path, json_encode($change($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}

function addGadget(string $root, ?Closure $change = null): void
{
    $package = $root . '/packages/gadget';
    mkdir($package . '/.github/workflows', recursive: true);

    foreach (['README.md', 'LICENSE-MIT', 'LICENSE-APACHE', '.github/workflows/close-pull-request.yml', 'composer.json'] as $file) {
        copy($root . '/packages/widget/' . $file, $package . '/' . $file);
    }

    mutateJson($package . '/composer.json', fn(array $c): array => ($change ?? fn(array $c): array => $c)([
        ...$c,
        'name' => 'psr-discovery/gadget',
        'autoload' => ['psr-4' => ['PsrDiscovery\\Gadget\\' => 'src/']],
    ]));
    mutateJson($root . '/composer.json', fn(array $c): array => [
        ...$c,
        'require-dev' => [...$c['require-dev'], 'psr-discovery/gadget' => '@dev'],
    ]);
    file_put_contents($root . '/phpunit.xml.dist', str_replace(
        '</testsuites>',
        '<testsuite name="gadget"><directory>packages/gadget/tests</directory></testsuite></testsuites>',
        (string) file_get_contents($root . '/phpunit.xml.dist'),
    ));
}

function widgetJson(Closure $change): Closure
{
    return fn(string $root) => mutateJson($root . '/packages/widget/composer.json', $change);
}

function violations(string $root): array
{
    return array_map(strval(...), new Validator($root)->validate());
}

function removeTree(string $path): void
{
    if (!is_dir($path)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($path);
}

afterEach(function (): void {
    foreach ($GLOBALS['psr-discovery-fixtures'] ?? [] as $root) {
        removeTree($root);
    }

    $GLOBALS['psr-discovery-fixtures'] = [];
});

it('creates fixtures in the temporary directory', function (): string {
    $root = monorepoFixture();

    expect(is_dir($root))->toBeTrue();

    return $root;
});

it('removes fixtures after each test', function (string $root): void {
    expect(is_dir($root))->toBeFalse();
})->depends('it creates fixtures in the temporary directory');

it('accepts a valid monorepo', function (): void {
    expect(new Validator(monorepoFixture())->validate())->toBe([]);
});

it('accepts a valid monorepo with a sibling dependency', function (): void {
    $root = monorepoFixture(fn(string $root) => addGadget($root, fn(array $c): array => [
        ...$c,
        'require' => [...$c['require'], 'psr-discovery/widget' => '^2.0'],
    ]));

    expect(violations($root))->toBe([]);
});

it('exposes violations as readonly values', function (): void {
    $violation = new Violation('widget', 'name', 'Broken.');

    expect($violation->package)->toBe('widget')
        ->and($violation->rule)->toBe('name')
        ->and($violation->message)->toBe('Broken.')
        ->and((string) $violation)->toBe('widget: [name] Broken.');
});

it('rejects a malformed composer.json and skips the other rules', function (): void {
    $root = monorepoFixture(fn(string $root) => file_put_contents($root . '/packages/widget/composer.json', '{'));

    expect(violations($root))->toBe(['widget: [json] composer.json is missing or is not valid JSON.']);
});

it('rejects a missing composer.json', function (): void {
    $root = monorepoFixture(fn(string $root) => unlink($root . '/packages/widget/composer.json'));

    expect(violations($root))->toBe(['widget: [json] composer.json is missing or is not valid JSON.']);
});

it('rejects a composer.json that is not an object', function (): void {
    $root = monorepoFixture(fn(string $root) => file_put_contents($root . '/packages/widget/composer.json', '"widget"'));

    expect(violations($root))->toBe(['widget: [json] composer.json is missing or is not valid JSON.']);
});

it('rejects a wrong package name', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'name' => 'acme/widget']));

    expect(violations($root))->toBe(['widget: [name] Package name must be "psr-discovery/widget"; found "acme/widget".']);
});

it('rejects a single licence', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'license' => 'MIT']));

    expect(violations($root))->toBe(['widget: [license] License must be ["MIT","Apache-2.0"]; found "MIT".']);
});

it('rejects an older PHP floor', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'require' => [...$c['require'], 'php' => '^8.4']]));

    expect(violations($root))->toBe(['widget: [php] require.php must be "^8.5"; found "^8.4".']);
});

it('rejects a missing PHP floor', function (): void {
    $root = monorepoFixture(widgetJson(function (array $c): array {
        unset($c['require']['php']);

        return $c;
    }));

    expect(violations($root))->toBe(['widget: [php] require.php must be "^8.5"; found null.']);
});

it('rejects a runtime dependency outside psr namespaces', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'require' => [...$c['require'], 'guzzlehttp/guzzle' => '^7']]));

    expect(violations($root))
        ->toBe(['widget: [dependencies] "guzzlehttp/guzzle" is not allowed; packages may require only php, ext-*, psr/*, psr-discovery/*, composer-runtime-api, composer-plugin-api and composer/semver.']);
});

it('lets a framework bridge require its framework', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'require' => [...$c['require'], 'guzzlehttp/guzzle' => '^7']]));

    expect(array_map(strval(...), new Validator($root, frameworks: ['widget' => '/^guzzlehttp\//'])->validate()))->toBe([]);
});

it('keeps a framework to the bridge it is allowed for', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'require' => [...$c['require'], 'guzzlehttp/guzzle' => '^7']]));

    expect(array_map(strval(...), new Validator($root, frameworks: ['gadget' => '/^guzzlehttp\//'])->validate()))
        ->toBe(['widget: [dependencies] "guzzlehttp/guzzle" is not allowed; packages may require only php, ext-*, psr/*, psr-discovery/*, composer-runtime-api, composer-plugin-api and composer/semver.']);
});

it('accepts the Composer runtime dependencies', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'require' => [
        ...$c['require'],
        'composer-runtime-api' => '^2.2',
        'composer-plugin-api' => '^2.6',
        'composer/semver' => '^3.4',
    ]]));

    expect(violations($root))->toBe([]);
});

it('rejects a sibling that does not exist', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'require' => [...$c['require'], 'psr-discovery/missing' => '^0.1']]));

    expect(violations($root))->toBe(['widget: [sibling] "psr-discovery/missing" is not a package in this repository.']);
});

it('rejects a sibling constraint outside the lockstep version', function (): void {
    $root = monorepoFixture(fn(string $root) => addGadget($root, fn(array $c): array => [
        ...$c,
        'require' => [...$c['require'], 'psr-discovery/widget' => '^1.0'],
    ]));

    expect(violations($root))->toBe(['gadget: [sibling] "psr-discovery/widget" must be required as "^2.0"; found "^1.0".']);
});

it('checks sibling constraints against the major it is given', function (): void {
    $root = monorepoFixture(fn(string $root) => addGadget($root, fn(array $c): array => [
        ...$c,
        'require' => [...$c['require'], 'psr-discovery/widget' => '^2.0'],
    ]));

    expect(array_map(strval(...), new Validator($root, major: 3)->validate()))
        ->toBe(['gadget: [sibling] "psr-discovery/widget" must be required as "^3.0"; found "^2.0".']);
});

it('rejects a branch alias, since packages take their version from the branch', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'extra' => ['branch-alias' => ['dev-main' => '2.0.x-dev']]]));

    expect(violations($root))->toBe(['widget: [version] Packages take their version from the 2.x branch; remove extra.branch-alias.']);
});

it('rejects more than one PSR-4 root', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'autoload' => ['psr-4' => [
        'PsrDiscovery\\Widget\\' => 'src/',
        'PsrDiscovery\\Extra\\' => 'extra/',
    ]]]));

    expect(violations($root))->toBe(['widget: [autoload] autoload.psr-4 must have exactly one entry; found 2.']);
});

it('rejects a namespace outside PsrDiscovery', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'autoload' => ['psr-4' => ['App\\' => 'src/']]]));

    expect(violations($root))->toBe(['widget: [autoload] The PSR-4 namespace must start with "PsrDiscovery\\"; found "App\\".']);
});

it('rejects a PSR-4 root that does not map to src', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'autoload' => ['psr-4' => ['PsrDiscovery\\Widget\\' => 'lib/']]]));

    expect(violations($root))->toBe(['widget: [autoload] PSR-4 namespace "PsrDiscovery\\Widget\\" must map to "src/"; found "lib/".']);
});

it('rejects two packages sharing a namespace', function (): void {
    $root = monorepoFixture(fn(string $root) => addGadget($root, fn(array $c): array => [
        ...$c,
        'autoload' => ['psr-4' => ['PsrDiscovery\\Widget\\' => 'src/']],
    ]));

    expect(violations($root))->toBe([
        'gadget: [autoload] PSR-4 namespace "PsrDiscovery\\Widget\\" is also used by "widget".',
        'widget: [autoload] PSR-4 namespace "PsrDiscovery\\Widget\\" is also used by "gadget".',
    ]);
});

it('rejects a missing README', function (): void {
    $root = monorepoFixture(fn(string $root) => unlink($root . '/packages/widget/README.md'));

    expect(violations($root))->toBe(['widget: [files] README.md is missing.']);
});

it('rejects an edited licence', function (): void {
    $root = monorepoFixture(fn(string $root) => file_put_contents($root . '/packages/widget/LICENSE-MIT', "Edited\n"));

    expect(violations($root))->toBe(['widget: [files] LICENSE-MIT must be identical to the root copy.']);
});

it('rejects an edited close-pull-request workflow', function (): void {
    $root = monorepoFixture(fn(string $root) => file_put_contents($root . '/packages/widget/.github/workflows/close-pull-request.yml', "edited\n"));

    expect(violations($root))
        ->toBe(['widget: [files] .github/workflows/close-pull-request.yml must be identical to tools/templates/close-pull-request.yml.']);
});

it('rejects a package missing from the test suites', function (): void {
    $root = monorepoFixture(fn(string $root) => file_put_contents($root . '/phpunit.xml.dist', '<phpunit/>'));

    expect(violations($root))->toBe(['widget: [testsuite] phpunit.xml.dist has no <directory>packages/widget/tests</directory> entry.']);
});

it('rejects a package missing from the root require-dev', function (): void {
    $root = monorepoFixture(fn(string $root) => mutateJson($root . '/composer.json', fn(array $c): array => [...$c, 'require-dev' => []]));

    expect(violations($root))->toBe(['widget: [root] Root composer.json require-dev must contain "psr-discovery/widget": "@dev".']);
});

function widgetReadme(Closure $change): Closure
{
    return function (string $root) use ($change): void {
        $path = $root . '/packages/widget/README.md';
        file_put_contents($path, $change((string) file_get_contents($path)));
    };
}

it('leaves a package the root cannot install out of the root rules', function (): void {
    $root = monorepoFixture(function (string $root): void {
        mutateJson($root . '/composer.json', fn(array $c): array => [...$c, 'require-dev' => []]);
        file_put_contents($root . '/phpunit.xml.dist', '<phpunit/>');
    });

    expect(array_map(strval(...), new Validator($root, detached: ['widget'])->validate()))->toBe([]);
});

it('rejects a README without an Errors section when the package has exceptions', function (): void {
    $root = monorepoFixture(function (string $root): void {
        mkdir($root . '/packages/widget/src/Exceptions');
        widgetReadme(fn(string $readme): string => str_replace("## Errors\n\nWidgets never fail.\n\n", '', $readme))($root);
    });

    expect(violations($root))->toBe(['widget: [readme] README.md is missing a "## Errors" section.']);
});

it('does not require Testing or Errors sections when the package has neither', function (): void {
    $root = monorepoFixture(widgetReadme(fn(string $readme): string => str_replace(
        ["## Testing\n\nWidgets need no fakes.\n\n", "## Errors\n\nWidgets never fail.\n\n"],
        '',
        $readme,
    )));

    expect(violations($root))->toBe([]);
});

it('rejects README sections out of order', function (): void {
    $root = monorepoFixture(widgetReadme(fn(string $readme): string => str_replace(
        ['## Installation', '## Quickstart', '## Swap'],
        ['## Swap', '## Installation', '## Quickstart'],
        $readme,
    )));

    expect(violations($root))->toBe([
        'widget: [readme] README.md has "## Quickstart" before "## Installation"; sections must follow the order Installation, Quickstart, Core concepts, Testing, Errors, Next steps.',
    ]);
});

it('does not count a heading inside a code fence as a section', function (): void {
    $root = monorepoFixture(function (string $root): void {
        mkdir($root . '/packages/widget/src/Testing');
        widgetReadme(fn(string $readme): string => str_replace("## Testing\n", "```\n## Testing\n```\n", $readme))($root);
    });

    expect(violations($root))->toBe(['widget: [readme] README.md is missing a "## Testing" section.']);
});

it('accepts headings that start with the section name', function (): void {
    $root = monorepoFixture(widgetReadme(fn(string $readme): string => str_replace('## Testing', '## Testing with widgets', $readme)));

    expect(violations($root))->toBe([]);
});

it('rejects a README that does not mention a public method', function (): void {
    $root = monorepoFixture(widgetReadme(fn(string $readme): string => str_replace('->resize(3)', '', $readme)));

    expect(violations($root))->toBe(['widget: [docs] README.md does not mention Widget::resize().']);
});

it('does not accept a longer name as a mention', function (): void {
    $root = monorepoFixture(widgetReadme(fn(string $readme): string => str_replace(
        ['->resize(3)', 'Widget::LIMIT', '$widget->size'],
        ['->resized(3)->unresize(1)', 'Widget::LIMITS', '$widget->sizes'],
        $readme,
    )));

    expect(violations($root))->toBe([
        'widget: [docs] README.md does not mention Widget::$size.',
        'widget: [docs] README.md does not mention Widget::LIMIT.',
        'widget: [docs] README.md does not mention Widget::resize().',
    ]);
});

it('accepts a property named with a dollar sign', function (): void {
    $root = monorepoFixture(widgetReadme(fn(string $readme): string => str_replace('$widget->size', '$widget->other', $readme) . "\nRead \$size for the size.\n"));

    expect(violations($root))->toBe([]);
});

it('rejects a README that does not mention a public type', function (): void {
    $root = monorepoFixture(widgetReadme(fn(string $readme): string => str_replace(['new Widget(size: 2)', 'Widget::LIMIT'], ['make(size: 2)', 'LIMIT'], $readme)));

    expect(violations($root))->toBe(['widget: [docs] README.md does not mention Widget.']);
});

it('checks nothing in a README that is missing', function (): void {
    $root = monorepoFixture(function (string $root): void {
        mkdir($root . '/packages/widget/src/Exceptions');
        unlink($root . '/packages/widget/README.md');
    });

    expect(violations($root))->toBe(['widget: [files] README.md is missing.']);
});

it('requires the qualified name of types that share a short name', function (): void {
    $root = monorepoFixture(function (string $root): void {
        mkdir($root . '/packages/widget/src/Testing');
        file_put_contents($root . '/packages/widget/src/Testing/Widget.php', '<?php namespace PsrDiscovery\Widget\Testing; final class Widget {}');
    });

    expect(violations($root))->toBe(['widget: [docs] README.md does not mention Testing\Widget.']);
});

it('accepts a qualified mention of a type that shares a short name', function (): void {
    $root = monorepoFixture(function (string $root): void {
        mkdir($root . '/packages/widget/src/Testing');
        file_put_contents($root . '/packages/widget/src/Testing/Widget.php', '<?php namespace PsrDiscovery\Widget\Testing; final class Widget {}');
        widgetReadme(fn(string $readme): string => $readme . "\nUse PsrDiscovery\\Widget\\Testing\\Widget in tests.\n")($root);
    });

    expect(violations($root))->toBe([]);
});

it('reports a source file it cannot parse as a violation', function (): void {
    $root = monorepoFixture(fn(string $root) => file_put_contents($root . '/packages/widget/src/Broken.php', '<?php final class {'));

    expect(violations($root))->toHaveCount(1)
        ->and(violations($root)[0])->toStartWith('widget: [docs] Cannot parse src/Broken.php: Syntax error');
});

it('keeps the real repository valid', function (): void {
    expect(violations(dirname(__DIR__, 3)))->toBe([]);
});

it('reports every rule a package breaks, in rule order', function (): void {
    $root = monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'name' => 'acme/widget', 'license' => 'MIT']));

    expect(violations($root))->toBe([
        'widget: [name] Package name must be "psr-discovery/widget"; found "acme/widget".',
        'widget: [license] License must be ["MIT","Apache-2.0"]; found "MIT".',
    ]);
});

it('treats a repository without packages as valid', function (): void {
    $root = monorepoFixture(fn(string $root) => removeTree($root . '/packages/widget'));

    expect(violations($root))->toBe([]);
});

it('reports success from the command line', function (): void {
    $process = proc_open(
        [PHP_BINARY, __DIR__ . '/../../bin/monorepo', 'validate', monorepoFixture()],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
    );
    $output = stream_get_contents($pipes[1]);

    expect(proc_close($process))->toBe(0)
        ->and(trim((string) $output))->toBe('All 1 packages valid.');
});

it('reports violations from the command line', function (): void {
    $process = proc_open(
        [PHP_BINARY, __DIR__ . '/../../bin/monorepo', 'validate', monorepoFixture(widgetJson(fn(array $c): array => [...$c, 'name' => 'acme/widget']))],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
    );
    $output = stream_get_contents($pipes[1]);

    expect(proc_close($process))->toBe(1)
        ->and(trim((string) $output))->toBe('widget: [name] Package name must be "psr-discovery/widget"; found "acme/widget".');
});
