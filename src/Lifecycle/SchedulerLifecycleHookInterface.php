<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Lifecycle;

interface SchedulerLifecycleHookInterface
{
    public function begin(string $kind, string $name): SchedulerLifecycleScopeInterface;
}
