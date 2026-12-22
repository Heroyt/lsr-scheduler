<?php

declare(strict_types=1);

namespace Lsr\Scheduler;

use InvalidArgumentException;

/**
 * A runner that can run the jobs of one group only.
 *
 * Several processes can then share the configured jobs, so that a long job in one group does not delay the jobs of
 * another (jobs run one after another within a process).
 */
interface SchedulerGroupRunnerInterface extends SchedulerRunnerInterface
{
    /**
     * Run only the jobs configured with the given `group`. Scheduled console commands have no group.
     *
     * @throws InvalidArgumentException When no job is configured with the group.
     */
    public function runGroup(string $group): void;
}
