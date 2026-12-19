<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use PsrDiscovery\Discover;
use PsrDiscovery\Source;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Yiisoft\Config\Config;
use Yiisoft\Config\ConfigPaths;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Yii\Console\CommandLoader;
use Yiisoft\Yii\Runner\BootstrapRunner;
use Yiisoft\Yii\Runner\Console\ConsoleApplicationRunner;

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

$console = new Application();
$console->setAutoExit(false);
$console->setCommandLoader(new CommandLoader($container, new ConsoleApplicationRunner(__DIR__)->getConfig()->get('params-console')['yiisoft/yii-console']['commands']));
$output = new BufferedOutput();
$code = $console->run(new ArrayInput(['command' => 'psr-discovery:explain', 'name' => 'logger', '--json' => true]), $output);
$rows = json_decode($output->fetch(), true);

if (0 !== $code || NullLogger::class !== ($rows[0]['class'] ?? null) || 'the container' !== ($rows[0]['origin'] ?? null)) {
    $failures[] = "The Yii console did not explain the logger of its container: it exited with {$code} and printed " . json_encode($rows) . '.';
}

if (!in_array('psr-discovery:explain', array_keys($console->all()), true)) {
    $failures[] = 'The Yii console does not list psr-discovery:explain.';
}

foreach ($failures as $failure) {
    echo $failure, PHP_EOL;
}

echo $failures === [] ? 'Yii attaches its container in both bootstrap groups, and its console explains it.' . PHP_EOL : '';

exit($failures === [] ? 0 : 1);
