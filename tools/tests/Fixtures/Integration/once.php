<?php

declare(strict_types=1);

return static function (array $context): void {
    $marker = $context['project'] . '/booted';

    if (is_file($marker)) {
        throw new RuntimeException('The application was booted before.');
    }

    touch($marker);
};
