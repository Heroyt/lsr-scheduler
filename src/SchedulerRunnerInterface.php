<?php

declare(strict_types=1);

namespace Lsr\Scheduler;

interface SchedulerRunnerInterface
{
    public function run(): void;

    public function stop(): void;
}
