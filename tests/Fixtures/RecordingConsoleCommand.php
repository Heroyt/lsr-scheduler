<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'test:record')]
final class RecordingConsoleCommand extends Command
{
    public ?string $value = null;
    public bool $force = false;
    public bool $applicationAvailable = false;
    public int $exitCode = self::SUCCESS;

    protected function configure(): void {
        $this->addArgument('value', InputArgument::OPTIONAL);
        $this->addOption('force', null, InputOption::VALUE_NONE);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $value = $input->getArgument('value');
        $this->value = is_string($value) ? $value : null;
        $this->force = (bool)$input->getOption('force');
        $this->applicationAvailable = $this->getApplication() !== null;
        $output->writeln('recorded');

        return $this->exitCode;
    }
}
