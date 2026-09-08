<?php

declare(strict_types=1);

namespace Tests\Commands;

use Lsr\Scheduler\Commands\SchedulerRunCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Fixtures\RecordingSchedulerRunner;

final class SchedulerRunCommandTest extends TestCase
{
    public function test_runs_scheduler(): void {
        $runner = new RecordingSchedulerRunner();
        $tester = new CommandTester(new SchedulerRunCommand($runner));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertTrue($runner->ran);
    }

    public function test_stops_scheduler_on_signal(): void {
        $runner = new RecordingSchedulerRunner();
        $command = new SchedulerRunCommand($runner);

        self::assertFalse($command->handleSignal(defined('SIGTERM') ? SIGTERM : 15));
        self::assertTrue($runner->stopped);
    }
}
