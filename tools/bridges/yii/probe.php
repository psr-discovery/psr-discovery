<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use PsrDiscovery\Discover;
use PsrDiscovery\Source;
use Yiisoft\Config\Config;
use Yiisoft\Config\ConfigPaths;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Yii\Runner\BootstrapRunner;

require __DIR__ . '/vendor/autoload.php';

$config = new Config(new ConfigPaths(__DIR__, 'config'));
$failures = [];

foreach (['bootstrap-web', 'bootstrap-console'] as $group) {
    Discover::reset();
    $container = new Container(ContainerConfig::create()->withDefinitions($config->get('di')));

    new BootstrapRunner($container, $config->get($group))->run();

    if (!Discover::logger() instanceof NullLogger || Discover::explain(LoggerInterface::class)->source !== Source::Container) {
        $failures[] = "The {$group} group did not attach the Yii container.";
    }
}

foreach ($failures as $failure) {
    echo $failure, PHP_EOL;
}

echo $failures === [] ? 'Yii attaches its container in both bootstrap groups.' . PHP_EOL : '';

exit($failures === [] ? 0 : 1);
