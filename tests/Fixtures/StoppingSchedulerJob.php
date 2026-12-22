<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Closure;
use Lsr\Scheduler\SchedulerJobContext;
use Lsr\Scheduler\SchedulerJobInterface;

final class StoppingSchedulerJob implements SchedulerJobInterface
{
    public int $runs = 0;
    public ?Closure $after = null;

    public function run(SchedulerJobContext $context): void {
        $this->runs++;
        if ($this->after !== null) {
            ($this->after)();
        }
    }
}
