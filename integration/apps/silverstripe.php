<?php

declare(strict_types=1);

use SilverStripe\Config\Collections\MemoryConfigCollection;
use SilverStripe\Core\Config\ConfigLoader;

return static function (array $context): void {
    ConfigLoader::inst()->pushManifest(new MemoryConfigCollection());
};
