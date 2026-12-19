<?php

declare(strict_types=1);

use Cake\Console\CommandRunner;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOutput;
use Cake\Http\BaseApplication as Cake;
use Cake\Routing\Router;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application as Laravel;
use PsrDiscovery\Integration\Runtime\Checks;
use Symfony\Bundle\FrameworkBundle\Console\Application as Console;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Yiisoft\Di\Container as Yii;
use Yiisoft\Yii\Console\CommandLoader;
use Yiisoft\Yii\Runner\Console\ConsoleApplicationRunner;

return static function (Checks $checks, array $context): void {
    $application = $context['application'];
    $missing = null;
    $run = static function (array $input) use ($application, $context): array {
        if ($application instanceof Laravel) {
            $kernel = $application->make(Kernel::class);

            return [$kernel->call('psr-discovery:explain', $input), $kernel->output()];
        }

        if ($application instanceof Cake) {
            Router::reload();
            $printed = tmpfile();
            $code = new CommandRunner(new $application($context['project'] . '/config'), 'cake')->run(
                ['cake', 'psr-discovery', 'explain', ...array_map(static fn(string $key): string => true === $input[$key] ? $key : $input[$key], array_keys($input))],
                new ConsoleIo(new ConsoleOutput($printed), new ConsoleOutput(tmpfile())),
            );
            rewind($printed);

            return [$code, (string) stream_get_contents($printed)];
        }

        if ($application instanceof Yii) {
            $console = new Application();
            $console->setCommandLoader(new CommandLoader($application, new ConsoleApplicationRunner($context['project'], configDirectory: '')->getConfig()->get('params-console')['yiisoft/yii-console']['commands']));
        } else {
            $console = new Console($application);
        }

        $console->setAutoExit(false);
        $output = new BufferedOutput();

        return [$console->run(new ArrayInput(['command' => 'psr-discovery:explain', ...$input]), $output), $output->fetch()];
    };

    $checks->attempt('psr-discovery:explain names what Discover returns', static function () use ($run, $context, &$missing): bool|string {
        [$code, $output] = $run(['--json' => true]);

        if (0 !== $code) {
            return "it exited with {$code}: {$output}";
        }

        $rows = json_decode($output, true, flags: JSON_THROW_ON_ERROR);

        foreach ($rows as $row) {
            $instance = $context['instances'][$row['shortcut']] ?? null;
            $class = null === $instance ? null : $instance::class;
            $missing ??= null === $class ? $row['shortcut'] : null;

            if ($row['class'] !== $class) {
                return "it names " . ($row['class'] ?? 'nothing') . " for {$row['shortcut']}, and Discover returns " . ($class ?? 'nothing');
            }
        }

        return 13 === count($rows) ? true : 'it printed ' . count($rows) . ' lines';
    });

    $checks->attempt('psr-discovery:explain lists what was tried and fails for what is not discovered', static function () use ($run, &$missing): bool|string {
        [$found, $output] = $run(['name' => 'container', '-v' => true]);
        [$code] = $run(['name' => (string) $missing]);

        return match (true) {
            0 !== $found || !str_contains($output, '    - container: selected') => "it printed {$output}",
            null === $missing => 'every shortcut is discovered, so nothing shows the exit code',
            1 !== $code => "it exited with {$code} for {$missing}",
            default => true,
        };
    });
};
