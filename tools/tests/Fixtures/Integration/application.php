<?php

declare(strict_types=1);

use PsrDiscovery\Integration\Runtime\Checks;

return static function (Checks $checks, array $context): void {
    $application = $context['application'];

    $checks->that('the app is given what the bootstrap returned', $application instanceof ArrayObject && $application['project'] === $context['project'], get_debug_type($application));
};
