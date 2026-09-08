<?php

declare(strict_types=1);

namespace Tests\Internal;

use DateTimeImmutable;
use Lsr\Scheduler\Internal\SchedulerJobMessage;
use Lsr\Scheduler\Internal\SchedulerJobMessageProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Trigger\PeriodicalTrigger;
use Tests\Fixtures\RecordingSchedulerJob;

final class SchedulerJobMessageProviderTest extends TestCase
{
    public function test_creates_fresh_message_with_scheduler_context(): void {
        $job = new RecordingSchedulerJob();
        $provider = new SchedulerJobMessageProvider('refresh-stats', $job);
        $triggeredAt = new DateTimeImmutable('2026-08-31 10:00:00 UTC');
        $nextTriggeredAt = new DateTimeImmutable('2026-08-31 10:00:30 UTC');
        $context = new MessageContext(
            'schedule_0',
            'message-id',
            new PeriodicalTrigger(30),
            $triggeredAt,
            $nextTriggeredAt,
        );

        $messages = iterator_to_array($provider->getMessages($context));

        self::assertCount(1, $messages);
        self::assertInstanceOf(SchedulerJobMessage::class, $messages[0]);
        self::assertSame($job, $messages[0]->job);
        self::assertSame('refresh-stats', $messages[0]->context->id);
        self::assertSame($triggeredAt, $messages[0]->context->scheduledAt);
        self::assertSame($nextTriggeredAt, $messages[0]->context->nextScheduledAt);
        self::assertSame('refresh-stats', $provider->getId());
        self::assertSame('refresh-stats', (string)$provider);
    }
}
