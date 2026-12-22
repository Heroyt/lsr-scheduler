<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Di;

use Lsr\Scheduler\Commands\SchedulerRunCommand;
use Lsr\Scheduler\Internal\ScheduledCommandMessage;
use Lsr\Scheduler\Internal\ScheduledCommandMessageHandler;
use Lsr\Scheduler\Internal\ScheduledCommandMessageProvider;
use Lsr\Scheduler\Internal\SchedulerJobMessage;
use Lsr\Scheduler\Internal\SchedulerJobMessageHandler;
use Lsr\Scheduler\Internal\SchedulerJobMessageProvider;
use Lsr\Scheduler\Internal\ScheduleServiceProvider;
use Lsr\Scheduler\SchedulerRunner;
use Lsr\Scheduler\SchedulerRunnerInterface;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\DI\Definitions\Statement;
use Nette\DI\InvalidConfigurationException;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use ReflectionAttribute;
use ReflectionClass;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Scheduler\Attribute\AsCronTask;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;
use Symfony\Component\Scheduler\Command\DebugCommand;
use Symfony\Component\Scheduler\Generator\MessageGenerator;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\Scheduler;

/**
 * @property-read object{
 *     sleep: int,
 *     state: string|null,
 *     lock: string|null,
 *     clock: string|null,
 *     processOnlyLastMissedRun: bool,
 *     jobs: array<string, object{
 *         cron: string|null,
 *         every: string|int|null,
 *         timezone: string|null,
 *         from: string|null,
 *         until: string,
 *         task: string,
 *         group: string|null
 *     }>
 * } $config
 */
final class SchedulerExtension extends CompilerExtension
{
    private ServiceDefinition $scheduleDefinition;

    /** @var array<string, ServiceDefinition> Schedule of each job group */
    private array $groupSchedules = [];

    public function getConfigSchema(): Schema {
        return Expect::structure([
            'sleep' => Expect::int(1_000_000)->min(1),
            'state' => Expect::string()->nullable()->default(null),
            'lock' => Expect::string()->nullable()->default(null),
            'clock' => Expect::string()->nullable()->default(null),
            'processOnlyLastMissedRun' => Expect::bool(false),
            'jobs' => Expect::arrayOf(
                Expect::structure([
                    'cron' => Expect::string()->nullable()->default(null),
                    'every' => Expect::anyOf(Expect::string(), Expect::int())->nullable()->default(null),
                    'timezone' => Expect::string()->nullable()->default('UTC'),
                    'from' => Expect::string()->nullable()->default(null),
                    'until' => Expect::string('3000-01-01'),
                    'task' => Expect::string()->required(),
                    'group' => Expect::string()->nullable()->default(null),
                ]),
            )->default([]),
        ]);
    }

    public function loadConfiguration(): void {
        parent::loadConfiguration();

        $builder = $this->getContainerBuilder();
        $config = $this->config;

        $handler = $builder->addDefinition($this->prefix('messageHandler'))
            ->setFactory(SchedulerJobMessageHandler::class)
            ->setAutowired(false);

        $commandHandler = $builder->addDefinition($this->prefix('commandMessageHandler'))
            ->setFactory(ScheduledCommandMessageHandler::class)
            ->setAutowired(false);

        $this->scheduleDefinition = $this->createSchedule($this->prefix('schedule'));

        foreach ($config->jobs as $id => $job) {
            $this->validateJob($id, $job->cron, $job->every);

            $provider = $builder->addDefinition($this->prefix('job.' . hash('xxh128', $id)))
                ->setFactory(SchedulerJobMessageProvider::class, [$id, $job->task])
                ->setAutowired(false);

            if ($job->cron !== null) {
                $recurringMessage = new Statement(
                    [RecurringMessage::class, 'cron'],
                    [$job->cron, $provider, $job->timezone],
                );
            } else {
                $recurringMessage = new Statement(
                    [RecurringMessage::class, 'every'],
                    [$job->every, $provider, $job->from, $job->until],
                );
            }

            $this->scheduleDefinition->addSetup('add', [$recurringMessage]);

            if ($job->group !== null) {
                $this->validateGroup($id, $job->group);
                $this->getGroupSchedule($job->group)->addSetup('add', [$recurringMessage]);
            }
        }

        $scheduleProvider = $builder->addDefinition($this->prefix('scheduleProvider'))
            ->setFactory(ScheduleServiceProvider::class, [$this->scheduleDefinition])
            ->setAutowired(false);

        $schedulerArguments = [
            [
                SchedulerJobMessage::class => $handler,
                ScheduledCommandMessage::class => $commandHandler,
            ],
            [$this->scheduleDefinition],
        ];
        if ($config->clock !== null) {
            $schedulerArguments[] = $config->clock;
        }

        $scheduler = $builder->addDefinition($this->prefix('scheduler'))
            ->setFactory(Scheduler::class, $schedulerArguments)
            ->setAutowired(false);

        $groupSchedulers = [];
        foreach ($this->groupSchedules as $group => $groupSchedule) {
            $groupSchedulers[$group] = $builder->addDefinition($this->prefix('scheduler.group.' . hash('xxh128', $group)))
                ->setFactory(Scheduler::class, [
                    [
                        SchedulerJobMessage::class => $handler,
                        ScheduledCommandMessage::class => $commandHandler,
                    ],
                    [],
                    ...($config->clock !== null ? [$config->clock] : []),
                ])
                ->addSetup('addMessageGenerator', [
                    new Statement(MessageGenerator::class, [
                        $groupSchedule,
                        'schedule_group_' . $group,
                        $config->clock ?? new Statement(Clock::class),
                    ]),
                ])
                ->setAutowired(false);
        }

        $builder->addDefinition($this->prefix('runner'))
            ->setFactory(SchedulerRunner::class, [$scheduler, $config->sleep, $groupSchedulers])
            ->setType(SchedulerRunnerInterface::class);

        $builder->addDefinition($this->prefix('commands.run'))
            ->setFactory(SchedulerRunCommand::class)
            ->setTags([
                'lsr' => true,
                'console' => true,
                'console.command' => true,
                'scheduler' => true,
                'command' => true,
            ]);

        $builder->addDefinition($this->prefix('commands.debug'))
            ->setFactory(DebugCommand::class, [$scheduleProvider])
            ->setTags([
                'lsr' => true,
                'console' => true,
                'console.command' => true,
                'scheduler' => true,
                'command' => true,
            ]);
    }

    public function beforeCompile(): void {
        parent::beforeCompile();

        foreach ($this->getContainerBuilder()->findByType(Command::class) as $command) {
            if ( ! $command instanceof ServiceDefinition) {
                continue;
            }

            $class = $this->getCommandClass($command);
            if ($class === null) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            $index = 0;
            foreach ($reflection->getAttributes(AsCronTask::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                /** @var AsCronTask $task */
                $task = $attribute->newInstance();
                $this->addCronCommand($command, $task, $index++);
            }
            $periodicAttributes = $reflection->getAttributes(
                AsPeriodicTask::class,
                ReflectionAttribute::IS_INSTANCEOF,
            );
            foreach ($periodicAttributes as $attribute) {
                /** @var AsPeriodicTask $task */
                $task = $attribute->newInstance();
                $this->addPeriodicCommand($command, $task, $index++);
            }
        }
    }

    private function addCronCommand(ServiceDefinition $command, AsCronTask $task, int $index): void {
        $this->validateCommandAttribute($command, $task->schedule, $task->method, $task->transports);
        $provider = $this->addCommandProvider($command, 'cron', $index, $task->arguments);
        $message = new Statement(
            [RecurringMessage::class, 'cron'],
            [$task->expression, $provider, $task->timezone],
        );

        $this->scheduleDefinition->addSetup('add', [$this->withJitter($message, $task->jitter)]);
    }

    private function addPeriodicCommand(ServiceDefinition $command, AsPeriodicTask $task, int $index): void {
        $this->validateCommandAttribute($command, $task->schedule, $task->method, $task->transports);
        if (is_int($task->frequency) && $task->frequency < 1) {
            throw new InvalidConfigurationException(
                sprintf('Scheduled command service "%s" interval must be greater than zero.', $command->getName()),
            );
        }

        $provider = $this->addCommandProvider($command, 'every', $index, $task->arguments);
        $message = new Statement(
            [RecurringMessage::class, 'every'],
            [$task->frequency, $provider, $task->from, $task->until ?? '3000-01-01'],
        );

        $this->scheduleDefinition->addSetup('add', [$this->withJitter($message, $task->jitter)]);
    }

    /**
     * @param array<string|int, mixed>|string|null $arguments
     */
    private function addCommandProvider(
        ServiceDefinition $command,
        string $trigger,
        int $index,
        array|string|null $arguments,
    ): ServiceDefinition {
        $id = sprintf('%s:%s:%d', $command->getName(), $trigger, $index);

        return $this->getContainerBuilder()
            ->addDefinition($this->prefix('command.' . hash('xxh128', $id)))
            ->setFactory(ScheduledCommandMessageProvider::class, [$id, $command, $arguments])
            ->setAutowired(false);
    }

    private function withJitter(Statement $message, ?int $jitter): Statement {
        if ($jitter === null || $jitter === 0) {
            return $message;
        }
        if ($jitter < 0) {
            throw new InvalidConfigurationException('Scheduler jitter cannot be negative.');
        }

        return new Statement([$message, 'withJitter'], [$jitter]);
    }

    private function createSchedule(string $name): ServiceDefinition {
        $definition = $this->getContainerBuilder()->addDefinition($name)
            ->setFactory(Schedule::class)
            ->setAutowired(false)
            ->addSetup('processOnlyLastMissedRun', [$this->config->processOnlyLastMissedRun]);

        if ($this->config->state !== null) {
            $definition->addSetup('stateful', [$this->config->state]);
        }
        if ($this->config->lock !== null) {
            $definition->addSetup('lock', [$this->config->lock]);
        }

        return $definition;
    }

    private function getGroupSchedule(string $group): ServiceDefinition {
        return $this->groupSchedules[$group] ??= $this->createSchedule(
            $this->prefix('schedule.group.' . hash('xxh128', $group)),
        );
    }

    private function validateGroup(string $id, string $group): void {
        if (preg_match('/^[A-Za-z0-9._-]+$/', $group) !== 1) {
            throw new InvalidConfigurationException(
                sprintf('Scheduler job "%s" group "%s" may only contain letters, digits, ".", "_" and "-".', $id, $group),
            );
        }
    }

    /**
     * @param array<string>|string|null $transports
     */
    private function validateCommandAttribute(
        ServiceDefinition $command,
        string $schedule,
        ?string $method,
        array|string|null $transports,
    ): void {
        if ($schedule !== 'default') {
            throw new InvalidConfigurationException(
                sprintf(
                    'Scheduled command service "%s" must use the default schedule; '
                    . 'multiple schedules are not supported.',
                    $command->getName(),
                ),
            );
        }
        if ($method !== null) {
            throw new InvalidConfigurationException(
                sprintf('Scheduled command service "%s" cannot configure a task method.', $command->getName()),
            );
        }
        if ($transports !== null) {
            throw new InvalidConfigurationException(
                sprintf('Scheduled command service "%s" cannot configure Messenger transports.', $command->getName()),
            );
        }
    }

    /**
     * @return class-string<Command>|null
     */
    private function getCommandClass(ServiceDefinition $command): ?string {
        $factory = $command->getFactory()->entity;
        if (is_string($factory) && is_a($factory, Command::class, true)) {
            return $factory;
        }

        $type = $command->getType();
        if (is_string($type) && is_a($type, Command::class, true)) {
            return $type;
        }

        return null;
    }

    private function validateJob(string $id, ?string $cron, string|int|null $every): void {
        if (($cron === null) === ($every === null)) {
            throw new InvalidConfigurationException(
                sprintf('Scheduler job "%s" must configure exactly one of "cron" or "every".', $id),
            );
        }

        if (is_int($every) && $every < 1) {
            throw new InvalidConfigurationException(
                sprintf('Scheduler job "%s" interval must be greater than zero.', $id),
            );
        }
    }
}
