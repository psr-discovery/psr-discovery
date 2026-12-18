<?php

declare(strict_types=1);

$drush = [__DIR__ . '/vendor/bin/drush', '--root=' . __DIR__ . '/web', '--no-interaction'];

foreach ([['site:install', 'minimal', '--db-url=sqlite://sites/default/files/.ht.sqlite', '--yes'], ['php:script', __DIR__ . '/check.php']] as $command) {
    $process = proc_open([...$drush, ...$command], [1 => STDOUT, 2 => STDERR], $pipes, __DIR__);
    $status = is_resource($process) ? proc_close($process) : 1;

    if (0 !== $status) {
        exit($status);
    }
}
