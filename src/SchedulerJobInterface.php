<?php

declare(strict_types=1);

namespace Lsr\Scheduler;

interface SchedulerJobInterface
{
    public function run(SchedulerJobContext $context): void;
}
