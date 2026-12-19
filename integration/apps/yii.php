<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Log\Logger;
use Yiisoft\Yii\Runner\BootstrapRunner;
use Yiisoft\Yii\Runner\Http\HttpApplicationRunner;

return static function (array $context): Container {
    $config = new HttpApplicationRunner($context['project'], configDirectory: '')->getConfig();
    $container = new Container(ContainerConfig::create()->withDefinitions([...$config->get('di-web'), LoggerInterface::class => Logger::class]));

    new BootstrapRunner($container, $config->get('bootstrap-web'))->run();

    return $container;
};
