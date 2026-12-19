<?php

declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Cache\Engine\ArrayEngine;
use Cake\Console\CommandCollection;
use Cake\Http\BaseApplication;
use Cake\Http\MiddlewareQueue;
use Cake\Log\Engine\ArrayLog;
use Cake\Log\Log;

return static function (array $context): BaseApplication {
    $config = $context['project'] . '/config';

    if (!is_dir($config)) {
        mkdir($config);
    }

    file_put_contents("{$config}/bootstrap.php", "<?php\n");
    file_put_contents("{$config}/routes.php", "<?php\n");
    file_put_contents("{$config}/plugins.php", "<?php\n\nreturn ['PsrDiscovery/CakePHP' => []];\n");

    Log::setConfig('default', ['className' => ArrayLog::class]);
    Cache::setConfig('default', ['className' => ArrayEngine::class]);

    $application = new class ($config) extends BaseApplication {
        #[Override]
        public function console(CommandCollection $commands): CommandCollection
        {
            return $commands;
        }

        #[Override]
        public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
        {
            return $middlewareQueue;
        }
    };

    $application->bootstrap();
    $application->pluginBootstrap();

    return $application;
};
