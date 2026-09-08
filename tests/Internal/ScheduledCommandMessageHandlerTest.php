<?php

declare(strict_types=1);

namespace Tests\Internal;

use Lsr\Scheduler\Internal\ScheduledCommandMessage;
use Lsr\Scheduler\Internal\ScheduledCommandMessageHandler;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Fixtures\RecordingConsoleCommand;

final class ScheduledCommandMessageHandlerTest extends TestCase
{
    public function test_runs_command_with_array_arguments(): void {
        $command = new RecordingConsoleCommand();
        $output = new BufferedOutput();
        $handler = new ScheduledCommandMessageHandler(output: $output);

        $handler(new ScheduledCommandMessage($command, ['value' => 'stats', '--force' => true]));

        self::assertSame('stats', $command->value);
        self::assertTrue($command->force);
        self::assertSame("recorded\n", $output->fetch());
    }

    public function test_runs_command_with_string_arguments(): void {
        $command = new RecordingConsoleCommand();
        $handler = new ScheduledCommandMessageHandler(output: new BufferedOutput());

        $handler(new ScheduledCommandMessage($command, 'archive --force'));

        self::assertSame('archive', $command->value);
        self::assertTrue($command->force);
    }

    public function test_makes_application_available_while_command_runs(): void {
        $application = new Application();
        $command = new RecordingConsoleCommand();
        $handler = new ScheduledCommandMessageHandler($application, new BufferedOutput());

        $handler(new ScheduledCommandMessage($command, null));

        self::assertTrue($command->applicationAvailable);
        self::assertNull($command->getApplication());
    }

    public function test_throws_when_command_fails(): void {
        $command = new RecordingConsoleCommand();
        $command->exitCode = Command::FAILURE;
        $handler = new ScheduledCommandMessageHandler(output: new BufferedOutput());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('test:record');

        $handler(new ScheduledCommandMessage($command, null));
    }
}
