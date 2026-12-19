<?php

declare(strict_types=1);

namespace PsrDiscovery\Drupal\Drush\Commands;

use Drush\Attributes\Bootstrap;
use Drush\Boot\DrupalBootLevels;
use InvalidArgumentException;
use Override;
use PsrDiscovery\Discover;
use PsrDiscovery\Report;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'psr-discovery:explain', description: 'Show what PSR Discovery returns in this site')]
#[Bootstrap(level: DrupalBootLevels::FULL)]
final class ExplainCommand extends Command
{
    #[Override]
    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::OPTIONAL, 'One shortcut (httpClient) or interface; the exit code is then 1 when nothing is discovered for it')
            ->addOption('json', null, InputOption::VALUE_NONE, 'Print JSON');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $report = Report::of(Discover::discovery(), self::name($input->getArgument('name')));
        } catch (InvalidArgumentException $exception) {
            $output->writeln($exception->getMessage(), OutputInterface::OUTPUT_RAW);

            return self::INVALID;
        }

        $output->writeln(true === $input->getOption('json') ? $report->json() : $report->text($output->isVerbose()), OutputInterface::OUTPUT_RAW);

        return $report->code();
    }

    private static function name(mixed $name): ?string
    {
        return is_string($name) ? $name : null;
    }
}
