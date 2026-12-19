<?php

declare(strict_types=1);

$found = tempnam(sys_get_temp_dir(), 'psr-discovery');
$drush = [__DIR__ . '/vendor/bin/drush', '--root=' . __DIR__ . '/web', '--no-interaction'];
$run = static function (array $command, bool $capture = false) use ($found): array {
    $process = proc_open($command, [1 => $capture ? ['pipe', 'w'] : STDOUT, 2 => STDERR], $pipes, __DIR__, [...getenv(), 'PSR_DISCOVERY_FOUND' => $found]);
    $output = $capture ? (string) stream_get_contents($pipes[1]) : '';

    return [is_resource($process) ? proc_close($process) : 1, $output];
};

foreach ([['site:install', 'minimal', '--db-url=sqlite://sites/default/files/.ht.sqlite', '--yes'], ['php:script', __DIR__ . '/check.php']] as $command) {
    [$status] = $run([...$drush, ...$command]);

    if (0 !== $status) {
        exit($status);
    }
}

$expected = json_decode((string) file_get_contents($found), true);
$consoles = ['drush psr-discovery:explain' => [...$drush, 'psr-discovery:explain', '--json']];
$core = (require __DIR__ . '/vendor/composer/installed.php')['versions']['drupal/core']['version'];

if (version_compare($core, '11.4.0', '>=')) {
    $consoles['dr psr-discovery:explain'] = [__DIR__ . '/vendor/bin/dr', 'psr-discovery:explain', '--json'];
}

$failures = [];

foreach ($consoles as $name => $command) {
    [$status, $output] = $run($command, true);
    $rows = json_decode($output, true);
    $classes = is_array($rows) ? array_column($rows, 'class', 'shortcut') : null;

    if (0 !== $status || $classes !== $expected) {
        $failures[] = "{$name} exited with {$status} and named " . json_encode($classes) . ', and the site gets ' . json_encode($expected) . '.';
    }
}

echo [] === $failures ? implode(' and ', array_keys($consoles)) . ' explain what the site gets.' : implode(PHP_EOL, $failures), PHP_EOL;

exit([] === $failures ? 0 : 1);
