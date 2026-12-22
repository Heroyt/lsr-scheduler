<?php

declare(strict_types=1);

namespace Lsr\Scheduler;

use InvalidArgumentException;
use Symfony\Component\Scheduler\Scheduler;

final readonly class SchedulerRunner implements SchedulerGroupRunnerInterface
{
    /**
     * @param array<string, Scheduler> $groups Scheduler of each job group
     */
    public function __construct(
        private Scheduler $scheduler,
        private int $sleep = 1_000_000,
        private array $groups = [],
    ) {
        if ($sleep < 1) {
            throw new InvalidArgumentException('Scheduler sleep must be greater than zero.');
        }
    }

    public function run(): void {
        $this->scheduler->run(['sleep' => $this->sleep]);
    }

    public function runGroup(string $group): void {
        if ( ! isset($this->groups[$group])) {
            throw new InvalidArgumentException(
                sprintf(
                    'Scheduler job group "%s" is not configured (configured: %s).',
                    $group,
                    $this->groups === [] ? 'none' : implode(', ', array_keys($this->groups)),
                ),
            );
        }

        $this->groups[$group]->run(['sleep' => $this->sleep]);
    }

    public function stop(): void {
        $this->scheduler->stop();
        foreach ($this->groups as $scheduler) {
            $scheduler->stop();
        }
    }
}
