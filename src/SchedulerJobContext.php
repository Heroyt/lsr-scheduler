<?php

declare(strict_types=1);

namespace Lsr\Scheduler;

use DateTimeImmutable;

final readonly class SchedulerJobContext
{
    public function __construct(
        public string $id,
        public DateTimeImmutable $scheduledAt,
        public ?DateTimeImmutable $nextScheduledAt,
    ) {
    }
}
