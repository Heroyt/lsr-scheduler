<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Commands;

use InvalidArgumentException;
use Lsr\Scheduler\SchedulerGroupRunnerInterface;
use Lsr\Scheduler\SchedulerRunnerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\SignalableCommandInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'scheduler:run',
    description: 'Run configured scheduled jobs.',
)]
final class SchedulerRunCommand extends Command implements SignalableCommandInterface
{
    public function __construct(private readonly SchedulerRunnerInterface $runner) {
        parent::__construct();
    }

    protected function configure(): void {
        $this->addOption(
            'group',
            'g',
            InputOption::VALUE_REQUIRED,
            'Run only the jobs configured with this group (default: all jobs).',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $group = $input->getOption('group');
        if ($group === null) {
            $this->runner->run();

            return self::SUCCESS;
        }

        if ( ! $this->runner instanceof SchedulerGroupRunnerInterface) {
            $output->writeln('<error>The scheduler runner does not support job groups.</error>');

            return self::FAILURE;
        }

        try {
            $this->runner->runGroup((string) $group);
        } catch (InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return list<int>
     */
    public function getSubscribedSignals(): array {
        $signals = [];
        if (defined('SIGINT')) {
            $signals[] = SIGINT;
        }
        if (defined('SIGTERM')) {
            $signals[] = SIGTERM;
        }

        return $signals;
    }

    public function handleSignal(int $signal, int|false $previousExitCode = 0): int|false {
        $this->runner->stop();

        return false;
    }
}
