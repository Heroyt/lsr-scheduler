<?php

declare(strict_types=1);

namespace Tests\Internal;

use DateTimeImmutable;
use Lsr\Scheduler\Internal\ScheduledCommandMessage;
use Lsr\Scheduler\Internal\ScheduledCommandMessageProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Trigger\PeriodicalTrigger;
use Tests\Fixtures\RecordingConsoleCommand;

final class ScheduledCommandMessageProviderTest extends TestCase
{
    public function test_creates_command_message(): void {
        $command = new RecordingConsoleCommand();
        $arguments = ['value' => 'stats', '--force' => true];
        $provider = new ScheduledCommandMessageProvider('test:record:0', $command, $arguments);
        $triggeredAt = new DateTimeImmutable('2026-08-31 10:00:00 UTC');
        $context = new MessageContext(
            'schedule_0',
            'message-id',
            new PeriodicalTrigger(30),
            $triggeredAt,
        );

        $messages = iterator_to_array($provider->getMessages($context));

        self::assertCount(1, $messages);
        self::assertInstanceOf(ScheduledCommandMessage::class, $messages[0]);
        self::assertSame($command, $messages[0]->command);
        self::assertSame($arguments, $messages[0]->arguments);
        self::assertSame('test:record:0', $provider->getId());
        self::assertSame('test:record:0', (string)$provider);
    }
}
