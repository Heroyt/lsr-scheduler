<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Scheduler\Attribute\AsCronTask;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(name: 'test:scheduled')]
#[AsCronTask('0 * * * *', timezone: 'Europe/Prague', jitter: 10, arguments: ['value' => 'cron'])]
#[AsPeriodicTask(30, arguments: 'periodic')]
final class AttributedSchedulerCommand extends Command
{
    protected function configure(): void {
        $this->addArgument('value', InputArgument::OPTIONAL);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        return self::SUCCESS;
    }
}
