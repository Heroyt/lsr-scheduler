<?php

declare(strict_types=1);

namespace Tests\Di;

use Lsr\Scheduler\Commands\SchedulerRunCommand;
use Lsr\Scheduler\Di\SchedulerExtension;
use Lsr\Scheduler\Internal\ScheduledCommandMessage;
use Lsr\Scheduler\Internal\ScheduledCommandMessageHandler;
use Lsr\Scheduler\SchedulerRunnerInterface;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\InvalidConfigurationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Scheduler\Command\DebugCommand;
use Symfony\Component\Scheduler\Schedule;
use Tests\Fixtures\AttributedSchedulerCommand;
use Tests\Fixtures\RecordingConsoleCommand;
use Tests\Fixtures\RecordingSchedulerJob;

final class SchedulerExtensionTest extends TestCase
{
    public function test_compiles_configured_jobs_and_services(): void {
        $container = $this->compile([
            'services' => [
                'recordingJob' => ['create' => RecordingSchedulerJob::class],
                'scheduledCommand' => ['create' => AttributedSchedulerCommand::class],
                'recordingCommand' => ['create' => RecordingConsoleCommand::class],
                'application' => ['create' => Application::class],
                'output' => ['create' => BufferedOutput::class],
            ],
            'scheduler' => [
                'processOnlyLastMissedRun' => true,
                'jobs' => [
                    'cleanup' => [
                        'cron' => '0 * * * *',
                        'timezone' => 'Europe/Prague',
                        'task' => '@recordingJob',
                    ],
                    'refresh' => [
                        'every' => 30,
                        'task' => '@recordingJob',
                    ],
                ],
            ],
        ]);

        $schedule = $container->getService('scheduler.schedule');

        self::assertInstanceOf(Schedule::class, $schedule);
        self::assertCount(4, $schedule->getRecurringMessages());
        self::assertTrue($schedule->shouldProcessOnlyLastMissedRun());
        self::assertInstanceOf(SchedulerRunnerInterface::class, $container->getByType(SchedulerRunnerInterface::class));
        self::assertInstanceOf(SchedulerRunCommand::class, $container->getByType(SchedulerRunCommand::class));

        $debugCommand = $container->getByType(DebugCommand::class);
        self::assertInstanceOf(DebugCommand::class, $debugCommand);

        $tester = new CommandTester($debugCommand);
        self::assertSame(Command::SUCCESS, $tester->execute(['--date' => '2026-01-01 00:00:00 UTC']));
        self::assertStringContainsString('default', $tester->getDisplay());
        self::assertStringContainsString('cleanup', $tester->getDisplay());
        self::assertStringContainsString('refresh', $tester->getDisplay());

        $command = $container->getService('recordingCommand');
        $handler = $container->getService('scheduler.commandMessageHandler');
        self::assertInstanceOf(RecordingConsoleCommand::class, $command);
        self::assertInstanceOf(ScheduledCommandMessageHandler::class, $handler);

        $handler(new ScheduledCommandMessage($command, null));

        self::assertTrue($command->applicationAvailable);
    }

    public function test_rejects_job_without_trigger(): void {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('must configure exactly one');

        $this->compile([
            'services' => [
                'recordingJob' => ['create' => RecordingSchedulerJob::class],
            ],
            'scheduler' => [
                'jobs' => [
                    'cleanup' => ['task' => '@recordingJob'],
                ],
            ],
        ]);
    }

    public function test_rejects_job_with_both_triggers(): void {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('must configure exactly one');

        $this->compile([
            'services' => [
                'recordingJob' => ['create' => RecordingSchedulerJob::class],
            ],
            'scheduler' => [
                'jobs' => [
                    'cleanup' => [
                        'cron' => '* * * * *',
                        'every' => 60,
                        'task' => '@recordingJob',
                    ],
                ],
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function compile(array $config): Container {
        $compiler = new Compiler();
        $compiler->addExtension('scheduler', new SchedulerExtension());
        $compiler->addConfig($config);
        $className = 'SchedulerTestContainer' . str_replace('.', '', uniqid('', true));
        $compiler->setClassName($className);

        $code = (string)$compiler->compile();
        eval($code);

        /** @var Container $container */
        $container = new $className();
        $container->initialize();

        return $container;
    }
}
