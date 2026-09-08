<?php

declare(strict_types=1);

namespace Tests\Internal;

use DateTimeImmutable;
use Lsr\Scheduler\Internal\ScheduledCommandMessage;
use Lsr\Scheduler\Internal\ScheduledCommandMessageHandler;
use Lsr\Scheduler\Internal\SchedulerJobMessage;
use Lsr\Scheduler\Internal\SchedulerJobMessageHandler;
use Lsr\Scheduler\SchedulerJobContext;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Fixtures\RecordingConsoleCommand;
use Tests\Fixtures\RecordingSchedulerJob;

final class SchedulerLifecycleTest extends TestCase
{
    public function test_job_handler_reports_lifecycle_without_context_payload(): void {
        $hook = new RecordingSchedulerLifecycleHook();
        $handler = (new SchedulerJobMessageHandler())->setLifecycleHook($hook);
        $job = new RecordingSchedulerJob();
        $context = new SchedulerJobContext('cleanup', new DateTimeImmutable('2026-08-31 10:00:00 UTC'), null);

        $handler(new SchedulerJobMessage($job, $context));

        self::assertSame([
            ['kind' => 'job', 'name' => RecordingSchedulerJob::class],
        ], $hook->begins);
        self::assertSame([null], $hook->exitCodes);
        self::assertSame($context, $job->context);
    }

    public function test_command_failure_reports_exception_and_exit_code_without_arguments(): void {
        $hook = new RecordingSchedulerLifecycleHook();
        $command = new RecordingConsoleCommand();
        $command->exitCode = Command::FAILURE;
        $handler = (new ScheduledCommandMessageHandler(output: new BufferedOutput()))->setLifecycleHook($hook);

        try {
            $handler(new ScheduledCommandMessage($command, ['value' => 'private']));
            self::fail('Expected the command failure to be rethrown.');
        } catch (RuntimeException $exception) {
            self::assertSame($exception, $hook->exceptions[0]);
        }

        self::assertSame([
            ['kind' => 'command', 'name' => 'test:record'],
        ], $hook->begins);
        self::assertSame([Command::FAILURE], $hook->exitCodes);
    }
}
