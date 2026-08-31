<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;

/** @internal */
final readonly class ScheduledCommandMessageHandler
{
    private OutputInterface $output;

    public function __construct(
        private ?Application $application = null,
        ?OutputInterface $output = null,
    ) {
        $this->output = $output ?? new ConsoleOutput();
    }

    public function __invoke(ScheduledCommandMessage $message): void {
        $input = $this->createInput($message->arguments);
        $input->setInteractive(false);

        $originalApplication = $message->command->getApplication();
        if ($this->application !== null) {
            $message->command->setApplication($this->application);
        }

        try {
            $exitCode = $message->command->run($input, $this->output);
        } finally {
            $message->command->setApplication($originalApplication);
        }
        if ($exitCode !== Command::SUCCESS) {
            throw new \RuntimeException(
                sprintf(
                    'Scheduled command "%s" failed with exit code %d.',
                    $message->command->getName() ?? $message->command::class,
                    $exitCode,
                ),
            );
        }
    }

    /**
     * @param array<string|int, mixed>|string|null $arguments
     */
    private function createInput(array|string|null $arguments): InputInterface {
        if (is_array($arguments)) {
            return new ArrayInput($arguments);
        }

        return new StringInput($arguments ?? '');
    }
}
