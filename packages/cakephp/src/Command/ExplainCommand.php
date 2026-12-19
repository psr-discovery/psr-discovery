<?php

declare(strict_types=1);

namespace PsrDiscovery\CakePHP\Command;

use Cake\Console\Arguments;
use Cake\Console\BaseCommand;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Console\ConsoleOutput;
use InvalidArgumentException;
use Override;
use PsrDiscovery\Discover;
use PsrDiscovery\Report;

final class ExplainCommand extends BaseCommand
{
    #[Override]
    public static function defaultName(): string
    {
        return 'psr-discovery explain';
    }

    #[Override]
    public static function getDescription(): string
    {
        return 'Show what PSR Discovery returns in this application';
    }

    #[Override]
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        try {
            $report = Report::of(Discover::discovery(), $args->getArgument('name'));
        } catch (InvalidArgumentException $exception) {
            $io->err($exception->getMessage());

            return 2;
        }

        $io->setOutputAs(ConsoleOutput::RAW);
        $io->out(true === $args->getOption('json') ? $report->json() : $report->text(true === $args->getOption('verbose')));

        return $report->code();
    }

    #[Override]
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $name = $this->getName();
        $space = (int) strrpos($name, ' ');

        return $parser
            ->setRootName(substr($name, 0, $space))
            ->setCommand(substr($name, $space + 1))
            ->addArgument('name', ['help' => 'One shortcut (httpClient) or interface; the exit code is then 1 when nothing is discovered for it'])
            ->addOption('json', ['boolean' => true, 'help' => 'Print JSON']);
    }
}
