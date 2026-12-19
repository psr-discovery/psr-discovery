<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in([__DIR__ . '/packages', __DIR__ . '/tools', __DIR__ . '/benchmarks', __DIR__ . '/integration'])
    ->exclude(['v1/vendor', 'bridges/cakephp/vendor', 'bridges/drupal/vendor', 'bridges/drupal/web', 'bridges/symfony-6.4/vendor', 'bridges/symfony-flex/vendor', 'bridges/symfony-flex/config', 'bridges/yii/vendor'])
    ->append([__FILE__, __DIR__ . '/rector.php']);

return new Config()
    ->setRiskyAllowed(true)
    ->setRules([
        '@PER-CS' => true,
        '@PER-CS:risky' => true,
        '@PHP8x5Migration' => true,
        '@PHP8x5Migration:risky' => true,
        'declare_strict_types' => true,
        'final_class' => true,
        'global_namespace_import' => ['import_classes' => true, 'import_constants' => false, 'import_functions' => false],
        'no_superfluous_phpdoc_tags' => ['allow_mixed' => true],
        'no_unused_imports' => true,
        'ordered_imports' => ['imports_order' => ['class', 'function', 'const'], 'sort_algorithm' => 'alpha'],
    ])
    ->setFinder($finder);
