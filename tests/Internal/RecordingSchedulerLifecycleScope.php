<?php

declare(strict_types=1);

namespace Tests\Internal;

use Lsr\Scheduler\Lifecycle\SchedulerLifecycleScopeInterface;
use Throwable;

final readonly class RecordingSchedulerLifecycleScope implements SchedulerLifecycleScopeInterface
{
    public function __construct(private RecordingSchedulerLifecycleHook $hook) {
    }

    public function recordException(Throwable $exception): void {
        $this->hook->exceptions[] = $exception;
    }

    public function complete(?int $exitCode = null): void {
        $this->hook->exitCodes[] = $exitCode;
    }
}
