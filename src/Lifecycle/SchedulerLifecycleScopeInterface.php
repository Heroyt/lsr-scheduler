<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Lifecycle;

use Throwable;

interface SchedulerLifecycleScopeInterface
{
    public function recordException(Throwable $exception): void;

    public function complete(?int $exitCode = null): void;
}
