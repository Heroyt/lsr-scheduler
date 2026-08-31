<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lsr\Scheduler\SchedulerRunnerInterface;

final class RecordingSchedulerRunner implements SchedulerRunnerInterface
{
    public bool $ran = false;
    public bool $stopped = false;

    public function run(): void {
        $this->ran = true;
    }

    public function stop(): void {
        $this->stopped = true;
    }
}
