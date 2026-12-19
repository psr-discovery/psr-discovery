<?php

declare(strict_types=1);

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Logger\LoggerChannel;
use Psr\Cache\CacheItemPoolInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Drupal\Bootstrap;
use PsrDiscovery\Drupal\Drush\Commands\ExplainCommand;
use PsrDiscovery\Drupal\Internal\ConsoleServiceProvider;
use PsrDiscovery\Report;
use Symfony\Component\Console\DependencyInjection\AddConsoleCommandPass;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

beforeEach(function (): void {
    $this->configuration = $GLOBALS['conf'] ?? null;
});

afterEach(function (): void {
    $GLOBALS['conf'] = $this->configuration;
    Discover::reset();
    Drupal::unsetContainer();
});

/**
 * @return array{int, string}
 */
function explainSite(array $input, ?ContainerBuilder $container = null, array $options = []): array
{
    if (!$container instanceof ContainerBuilder) {
        $container = new ContainerBuilder();
        $container->set('logger.channel.default', new LoggerChannel('system'));
    }

    Drupal::setContainer($container);
    Bootstrap::attach();
    $tester = new CommandTester(new ExplainCommand());

    return [$tester->execute($input, $options), $tester->getDisplay()];
}

it('explains what the site gets', function (): void {
    expect(explainSite(['name' => 'logger']))->toBe([0, 'logger  ' . LoggerChannel::class . "  the container\n\nEach line is what Discover returns in this process. The instances were built to name them.\n"]);
});

it('prints every shortcut as JSON, and what was tried when asked to', function (): void {
    [$code, $json] = explainSite(['--json' => true]);
    [, $verbose] = explainSite(['name' => 'container'], options: ['verbosity' => OutputInterface::VERBOSITY_VERBOSE]);

    expect($code)->toBe(0)
        ->and(array_column(json_decode($json, true), 'shortcut'))->toBe(array_keys(Report::SHORTCUTS))
        ->and($verbose)->toContain("\n    - container: selected\n");
});

it('exits with 1 when nothing is discovered for the name, and with 2 for a name it does not know', function (): void {
    [$missing, $output] = explainSite(['name' => 'eventDispatcher']);
    [$unknown, $message] = explainSite(['name' => '<info>mailer</info>']);

    expect($missing)->toBe(1)
        ->and($output)->toStartWith('eventDispatcher  not discovered: ')
        ->and($unknown)->toBe(2)
        ->and($message)->toStartWith('"<info>mailer</info>" is not a shortcut, an interface or a class.');
});

it('prints what the container throws as it is, without reading it as markup', function (): void {
    $container = new class extends ContainerBuilder {
        #[Override]
        public function get(string $id, int $invalidBehavior = self::EXCEPTION_ON_INVALID_REFERENCE): ?object
        {
            throw new RuntimeException('The <info>pool</info> is closed.');
        }

        #[Override]
        public function has(string $id): bool
        {
            return CacheItemPoolInterface::class === $id;
        }
    };

    [$code, $output] = explainSite(['name' => 'cache'], $container);

    expect($code)->toBe(1)
        ->and($output)->toStartWith('cache  failed: RuntimeException: The <info>pool</info> is closed.');
});

it('is where Drush looks for the commands of a Composer package, and asks Drush for a booted site', function (): void {
    $class = new ReflectionClass(ExplainCommand::class);
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);

    expect($class->getName())->toBe(array_key_first($manifest['autoload']['psr-4']) . 'Drush\\Commands\\ExplainCommand')
        ->and(basename((string) $class->getFileName()))->toMatch('/.*(Command)s?\.php$/')
        ->and(array_map(static fn(ReflectionAttribute $attribute): string => $attribute->getName(), $class->getAttributes()))->toContain('Drush\\Attributes\\Bootstrap')
        ->and(new ExplainCommand()->getName())->toBe('psr-discovery:explain');
});

it('registers the command where the console of Drupal looks for commands', function (): void {
    $container = new ContainerBuilder();
    new ConsoleServiceProvider()->register($container);
    new AddConsoleCommandPass()->process($container);

    expect($container->getDefinition('console.command_loader')->getArgument(1))->toBe(['psr-discovery:explain' => ExplainCommand::class])
        ->and($container->getDefinition(ExplainCommand::class)->isPublic())->toBeTrue();
});

it('names its service provider where the kernel looks for the providers of a site, beside the ones a site named', function (mixed $before, array $after): void {
    $GLOBALS['conf'] = $before;

    Bootstrap::commands();

    expect($GLOBALS['conf'])->toBe($after);
})->with([
    'nothing' => [null, ['container_service_providers' => [ConsoleServiceProvider::class => ConsoleServiceProvider::class]]],
    'a site with a provider' => [
        ['container_yamls' => [], 'container_service_providers' => ['site' => 'Site\\Provider']],
        ['container_yamls' => [], 'container_service_providers' => ['site' => 'Site\\Provider', ConsoleServiceProvider::class => ConsoleServiceProvider::class]],
    ],
    'twice' => [
        ['container_service_providers' => [ConsoleServiceProvider::class => ConsoleServiceProvider::class]],
        ['container_service_providers' => [ConsoleServiceProvider::class => ConsoleServiceProvider::class]],
    ],
    'a value that is no list' => ['broken', ['container_service_providers' => [ConsoleServiceProvider::class => ConsoleServiceProvider::class]]],
    'providers that are no list' => [['container_service_providers' => 'broken'], ['container_service_providers' => [ConsoleServiceProvider::class => ConsoleServiceProvider::class]]],
]);
