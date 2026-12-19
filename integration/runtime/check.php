<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use PsrDiscovery\Discover;
use PsrDiscovery\Exceptions\NotDiscovered;
use PsrDiscovery\Integration\Runtime\Checks;
use PsrDiscovery\Integration\Runtime\EchoServer;
use PsrDiscovery\Integration\Runtime\Exercises;
use PsrDiscovery\Source;

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', 'stderr');

[, $autoload, $inputFile, $outputFile] = $argv;

require $autoload;

require __DIR__ . '/Checks.php';

require __DIR__ . '/EchoServer.php';

require __DIR__ . '/Exercises.php';

$input = json_decode((string) file_get_contents($inputFile), true, flags: JSON_THROW_ON_ERROR);
$packages = realpath($input['packages']) . DIRECTORY_SEPARATOR;
$checks = new Checks();
$server = new EchoServer(__DIR__ . '/echo.php');
$context = ['project' => $input['project'], 'url' => $server->url];
$deprecations = [];
$warnings = [];
$discovered = [];
$suggested = [];
$classes = [];
$instances = [];
$versions = [];
$previous = null;
$application = null;
$booted = false;

register_shutdown_function($server->stop(...));

$handler = static function (int $level, string $message, string $file = '', int $line = 0) use ($packages, &$deprecations, &$warnings, &$previous): bool {
    $deprecation = 0 !== ($level & (E_DEPRECATED | E_USER_DEPRECATED));

    if (str_starts_with($file, $packages)) {
        $entry = substr($file, strlen($packages)) . ":{$line}: {$message}";

        if ($deprecation) {
            $deprecations[$entry] = true;
        } elseif (0 !== (error_reporting() & $level)) {
            $warnings[$entry] = true;
        }
    }

    if ($deprecation) {
        return true;
    }

    return null !== $previous && false !== $previous($level, $message, $file, $line);
};

set_error_handler($handler);

foreach (InstalledVersions::getInstalledPackages() as $package) {
    if (str_starts_with($package, 'psr-discovery/') && $package !== InstalledVersions::getRootPackage()['name']) {
        $path = realpath((string) InstalledVersions::getInstallPath($package));
        $checks->that("{$package} is installed from this repository", is_string($path) && str_starts_with($path . DIRECTORY_SEPARATOR, $packages), 'it is installed from ' . var_export($path, true));
    }
}

if (null !== $input['bootstrap']) {
    fwrite(STDERR, "Running the bootstrap.\n");
    $checks->attempt('the bootstrap runs', static function () use ($input, $context, &$application, &$booted): bool {
        $application = (require $input['bootstrap'])($context);
        $booted = true;

        return true;
    });
    $installed = set_error_handler($handler);
    $previous = $installed === $handler ? null : $installed;
}

foreach ($input['interfaces'] as $method => $interface) {
    fwrite(STDERR, "Discovering {$method}.\n");

    try {
        $explanation = Discover::explain($interface);
        $instance = Discover::find($interface);
    } catch (Throwable $throwable) {
        $discovered[$method] = '(threw ' . $throwable::class . ')';
        $checks->that("{$method} is discovered without an exception", false, $throwable::class . ': ' . $throwable->getMessage());

        continue;
    }

    $classes[$method] = $explanation->class;
    $discovered[$method] = $explanation->found ? $explanation->class . ' from ' . match ($explanation->source) {
        Source::Binding => 'a binding',
        Source::Container => 'the container',
        default => $explanation->package,
    } : null;

    if (Source::Provider === $explanation->source) {
        $installed = $explanation->selected?->installed;
        $checks->that("{$method} names the installed version of {$explanation->package}", is_string($installed) && '' !== $installed, 'explain() has no version for it');
    }

    $checks->attempt("Discover::{$method}() returns what explain() names", static function () use ($method, $explanation, &$suggested): bool|string {
        try {
            $found = Discover::{$method}()::class;
        } catch (NotDiscovered $exception) {
            $found = null;
            $suggested[$method] = $exception->suggestion;
        }

        return $found === $explanation->class ? true : 'it returned ' . ($found ?? 'nothing');
    });

    if (null !== $instance) {
        $instances[$method] = $instance;
    }
}

$checks->attempt('vendor/bin/psr-discovery explains what the packages provide', static function () use ($autoload, $input, $classes): bool|string {
    $process = proc_open([PHP_BINARY, dirname($autoload) . '/bin/psr-discovery', 'explain', '--json', '--no-bootstrap'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = [stream_get_contents($pipes[1]), stream_get_contents($pipes[2])];
    $code = proc_close($process);

    if (0 !== $code) {
        return "it exited with {$code}: " . trim(implode("\n", $output));
    }

    $rows = array_column(json_decode((string) $output[0], true, flags: JSON_THROW_ON_ERROR), null, 'shortcut');

    foreach ($input['interfaces'] as $method => $interface) {
        if (($rows[$method]['interface'] ?? null) !== $interface) {
            return "it has no line for {$method}";
        }

        if (null === $input['bootstrap'] && array_key_exists($method, $classes) && $rows[$method]['class'] !== $classes[$method]) {
            return "it names " . ($rows[$method]['class'] ?? 'nothing') . " for {$method}, and Discover returns " . ($classes[$method] ?? 'nothing');
        }
    }

    return true;
});

foreach ($instances as $method => $instance) {
    if (isset($input['skip'][$method])) {
        $checks->skip("{$method} is exercised", $input['skip'][$method]);

        continue;
    }

    fwrite(STDERR, "Exercising {$method}.\n");
    Exercises::run($checks, $method, $instance, $instances, $server->url);
}

if (null !== $input['app']) {
    fwrite(STDERR, "Running the app.\n");
    $checks->attempt('the app runs', static function () use ($input, $checks, $context, $application, $instances): bool {
        (require $input['app'])($checks, $context + ['application' => $application, 'instances' => $instances]);

        return true;
    });
}

if ($booted) {
    fwrite(STDERR, "Booting through the binary.\n");
    $checks->attempt('vendor/bin/psr-discovery boots the application and explains what it gets', static function () use ($autoload, $input, $context, $classes): bool|string {
        $manifest = $input['project'] . '/composer.json';
        $named = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR)['extra']['psr-discovery']['bootstrap'] ?? null : null;
        $shim = $input['project'] . '/' . ($named ?? 'psr-discovery-bootstrap.php');
        is_dir(dirname($shim)) || mkdir(dirname($shim), recursive: true);
        file_put_contents($shim, "<?php\n\ndeclare(strict_types=1);\n\nreturn (require " . var_export($input['bootstrap'], true) . ')(' . var_export($context, true) . ");\n");
        $process = proc_open([PHP_BINARY, dirname($autoload) . '/bin/psr-discovery', 'explain', '--json', ...(null === $named ? ['--bootstrap=' . $shim] : [])], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $output = [stream_get_contents($pipes[1]), stream_get_contents($pipes[2])];
        $code = proc_close($process);

        if (0 !== $code) {
            return "it exited with {$code}: " . trim(implode("\n", $output));
        }

        $rows = array_column(json_decode((string) $output[0], true, flags: JSON_THROW_ON_ERROR), null, 'shortcut');

        foreach ($classes as $method => $class) {
            if (($rows[$method]['class'] ?? null) !== $class) {
                return 'it names ' . ($rows[$method]['class'] ?? 'nothing') . " for {$method}, and the application gets " . ($class ?? 'nothing');
            }
        }

        return true;
    });
}

$checks->that('the packages raise no deprecation', [] === $deprecations, implode("\n", array_keys($deprecations)));
$checks->that('the packages raise no warning', [] === $warnings, implode("\n", array_keys($warnings)));

foreach ($input['require'] as $package) {
    if (InstalledVersions::isInstalled($package)) {
        $versions[$package] = (string) InstalledVersions::getPrettyVersion($package);
    }
}

$server->stop();

file_put_contents($outputFile, json_encode([
    'checks' => $checks->all(),
    'discovered' => $discovered,
    'suggested' => $suggested,
    'versions' => $versions,
], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
