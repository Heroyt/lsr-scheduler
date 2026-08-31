<?php

declare(strict_types=1);

namespace Tests\Di;

use Lsr\Scheduler\Commands\SchedulerRunCommand;
use Lsr\Scheduler\Di\SchedulerExtension;
use Lsr\Scheduler\SchedulerRunnerInterface;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\InvalidConfigurationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Schedule;
use Tests\Fixtures\RecordingSchedulerJob;

final class SchedulerExtensionTest extends TestCase
{
    public function testCompilesConfiguredJobsAndServices(): void {
        $container = $this->compile([
            'services' => [
                'recordingJob' => ['create' => RecordingSchedulerJob::class],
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
        self::assertCount(2, $schedule->getRecurringMessages());
        self::assertTrue($schedule->shouldProcessOnlyLastMissedRun());
        self::assertInstanceOf(SchedulerRunnerInterface::class, $container->getByType(SchedulerRunnerInterface::class));
        self::assertInstanceOf(SchedulerRunCommand::class, $container->getByType(SchedulerRunCommand::class));
    }

    public function testRejectsJobWithoutTrigger(): void {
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

    public function testRejectsJobWithBothTriggers(): void {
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
