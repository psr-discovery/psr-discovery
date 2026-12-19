<?php

declare(strict_types=1);

use WpOrg\Requests\Autoload;

return static function (array $context): void {
    require_once $context['project'] . '/vendor/johnpbloch/wordpress-core/wp-includes/Requests/src/Autoload.php';

    Autoload::register();
};
