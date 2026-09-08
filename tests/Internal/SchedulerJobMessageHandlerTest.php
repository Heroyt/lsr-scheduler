<?php

declare(strict_types=1);

namespace Tests\Internal;

use DateTimeImmutable;
use Lsr\Scheduler\Internal\SchedulerJobMessage;
use Lsr\Scheduler\Internal\SchedulerJobMessageHandler;
use Lsr\Scheduler\SchedulerJobContext;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\RecordingSchedulerJob;

final class SchedulerJobMessageHandlerTest extends TestCase
{
    public function test_runs_configured_job(): void {
        $job = new RecordingSchedulerJob();
        $context = new SchedulerJobContext(
            'cleanup',
            new DateTimeImmutable('2026-08-31 10:00:00 UTC'),
            null,
        );

        (new SchedulerJobMessageHandler())(new SchedulerJobMessage($job, $context));

        self::assertSame($context, $job->context);
    }
}
