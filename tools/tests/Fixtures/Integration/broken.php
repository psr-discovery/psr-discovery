<?php

declare(strict_types=1);

return static function (array $context): void {
    throw new RuntimeException("The framework does not boot in {$context['project']}.");
};
