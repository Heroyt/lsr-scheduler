<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Lsr\Scheduler\SchedulerJobContext;
use Lsr\Scheduler\SchedulerJobInterface;

/** @internal */
final readonly class SchedulerJobMessage
{
    public function __construct(
        public SchedulerJobInterface $job,
        public SchedulerJobContext $context,
    ) {
    }
}
