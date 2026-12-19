<?php

declare(strict_types=1);

use PsrDiscovery\Integration\Runtime\Checks;

return static function (Checks $checks, array $context): void {
    require __DIR__ . '/packages/widget/src/Old.php';

    trigger_error('A warning of the application', E_USER_WARNING);
    @trigger_error('A silenced deprecation of a dependency', E_USER_DEPRECATED);

    $checks->that('the app sees the local server', str_starts_with($context['url'], 'http://127.0.0.1:'), $context['url']);
    $checks->that('the app gets what was discovered', isset($context['instances']['httpUriFactory']), implode(', ', array_keys($context['instances'])));
    $checks->that('the app can fail a check', false, 'on purpose');
};
