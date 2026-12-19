<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

return static function (array $context): Application {
    $base = $context['project'];

    foreach (['bootstrap/cache', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
        if (!is_dir("{$base}/{$directory}")) {
            mkdir("{$base}/{$directory}", 0o777, true);
        }
    }

    file_put_contents("{$base}/.env", implode("\n", [
        'APP_KEY=base64:' . base64_encode(random_bytes(32)),
        'CACHE_STORE=array',
        'LOG_CHANNEL=single',
        'SESSION_DRIVER=array',
        '',
    ]));

    $application = Application::configure(basePath: $base)->withMiddleware()->withExceptions()->create();
    $application->make(Kernel::class)->bootstrap();

    return $application;
};
