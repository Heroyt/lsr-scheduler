<?php

declare(strict_types=1);

namespace Lsr\Scheduler;

use InvalidArgumentException;
use Symfony\Component\Scheduler\Scheduler;

final readonly class SchedulerRunner implements SchedulerRunnerInterface
{
    public function __construct(
        private Scheduler $scheduler,
        private int $sleep = 1_000_000,
    ) {
        if ($sleep < 1) {
            throw new InvalidArgumentException('Scheduler sleep must be greater than zero.');
        }
    }

    public function run(): void {
        $this->scheduler->run(['sleep' => $this->sleep]);
    }

    public function stop(): void {
        $this->scheduler->stop();
    }
}
