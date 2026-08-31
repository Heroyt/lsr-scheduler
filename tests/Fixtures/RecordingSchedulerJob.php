<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lsr\Scheduler\SchedulerJobContext;
use Lsr\Scheduler\SchedulerJobInterface;

final class RecordingSchedulerJob implements SchedulerJobInterface
{
    public ?SchedulerJobContext $context = null;

    public function run(SchedulerJobContext $context): void {
        $this->context = $context;
    }
}
