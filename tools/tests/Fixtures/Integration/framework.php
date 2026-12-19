<?php

declare(strict_types=1);

return static function (array $context): void {
    set_error_handler(static function (int $level, string $message): bool {
        file_put_contents($GLOBALS['argv'][3] . '.handled', "{$message}\n", FILE_APPEND);

        return true;
    });
};
