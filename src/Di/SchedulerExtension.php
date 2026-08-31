<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Di;

use Lsr\Scheduler\Commands\SchedulerRunCommand;
use Lsr\Scheduler\Internal\SchedulerJobMessage;
use Lsr\Scheduler\Internal\SchedulerJobMessageHandler;
use Lsr\Scheduler\Internal\SchedulerJobMessageProvider;
use Lsr\Scheduler\SchedulerRunner;
use Lsr\Scheduler\SchedulerRunnerInterface;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\Statement;
use Nette\DI\InvalidConfigurationException;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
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
 *         task: string
 *     }>
 * } $config
 */
final class SchedulerExtension extends CompilerExtension
{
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

        $schedule = $builder->addDefinition($this->prefix('schedule'))
            ->setFactory(Schedule::class)
            ->setAutowired(false)
            ->addSetup('processOnlyLastMissedRun', [$config->processOnlyLastMissedRun]);

        if ($config->state !== null) {
            $schedule->addSetup('stateful', [$config->state]);
        }
        if ($config->lock !== null) {
            $schedule->addSetup('lock', [$config->lock]);
        }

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

            $schedule->addSetup('add', [$recurringMessage]);
        }

        $schedulerArguments = [
            [SchedulerJobMessage::class => $handler],
            [$schedule],
        ];
        if ($config->clock !== null) {
            $schedulerArguments[] = $config->clock;
        }

        $scheduler = $builder->addDefinition($this->prefix('scheduler'))
            ->setFactory(Scheduler::class, $schedulerArguments)
            ->setAutowired(false);

        $builder->addDefinition($this->prefix('runner'))
            ->setFactory(SchedulerRunner::class, [$scheduler, $config->sleep])
            ->setType(SchedulerRunnerInterface::class);

        $builder->addDefinition($this->prefix('commands.run'))
            ->setFactory(SchedulerRunCommand::class)
            ->setTags([
                'lsr' => true,
                'console' => true,
                'scheduler' => true,
                'command' => true,
            ]);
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
