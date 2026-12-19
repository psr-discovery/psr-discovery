<?php

declare(strict_types=1);

return [
    'description' => 'WordPress core and its bundled Requests library, reached through the PSR-18 adapter for it.',
    'require' => ['art4/requests-psr18-adapter' => '^1.3'],
    'replace' => ['rmccue/requests' => '*'],
    'bootstrap' => 'apps/wordpress.php',
    'expect' => [
        'httpClient' => 'Art4\Requests\Psr\HttpClient from art4/requests-psr18-adapter',
        'httpRequestFactory' => 'Art4\Requests\Psr\HttpClient from art4/requests-psr18-adapter',
    ],
    'versions' => [
        '6' => ['require' => ['johnpbloch/wordpress-core' => '^6.2']],
        '7' => ['require' => ['johnpbloch/wordpress-core' => '^7.0']],
    ],
];
