<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Lsr\Scheduler\Lifecycle\SchedulerLifecycleHookInterface;
use Lsr\Scheduler\Lifecycle\SchedulerLifecycleScopeInterface;
use Throwable;

/** @internal */
final readonly class SchedulerJobMessageHandler
{
    private SchedulerLifecycleHookInterface $lifecycleHook;

    public function setLifecycleHook(SchedulerLifecycleHookInterface $hook): static {
        $this->lifecycleHook = $hook;
        return $this;
    }

    public function __invoke(SchedulerJobMessage $message): void {
        $scope = $this->beginLifecycle($message->job::class);

        try {
            $message->job->run($message->context);
        } catch (Throwable $exception) {
            try {
                $scope?->recordException($exception);
            } catch (Throwable) {
                // Lifecycle hooks must never affect scheduled jobs.
            }
            throw $exception;
        } finally {
            try {
                $scope?->complete();
            } catch (Throwable) {
                // Lifecycle hooks must never affect scheduled jobs.
            }
        }
    }

    private function beginLifecycle(string $name): ?SchedulerLifecycleScopeInterface {
        if ( ! isset($this->lifecycleHook)) {
            return null;
        }

        try {
            return $this->lifecycleHook->begin('job', $name);
        } catch (Throwable) {
            return null;
        }
    }
}
