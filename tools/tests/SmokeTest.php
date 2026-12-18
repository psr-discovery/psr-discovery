<?php

declare(strict_types=1);

it('runs on PHP 8.5 or newer', function (): void {
    expect(PHP_VERSION_ID)->toBeGreaterThanOrEqual(80500);
});

it('indents the root composer.json with two spaces, as .editorconfig asks', function (): void {
    expect((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'))->toStartWith("{\n  \"name\"");
});
