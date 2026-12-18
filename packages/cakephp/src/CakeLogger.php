<?php

declare(strict_types=1);

namespace PsrDiscovery\CakePHP;

use Cake\Log\Log;
use Override;
use Psr\Log\AbstractLogger;
use Psr\Log\InvalidArgumentException;
use Stringable;

final class CakeLogger extends AbstractLogger
{
    /**
     * @param array<array-key, mixed> $context
     */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        if (!is_string($level) || !in_array($level, Log::levels(), true)) {
            throw new InvalidArgumentException(sprintf('PSR-3 defines no log level %s.', is_string($level) ? '"' . $level . '"' : get_debug_type($level)));
        }

        Log::write($level, $message, $context);
    }
}
