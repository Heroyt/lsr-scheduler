<?php

declare(strict_types=1);

namespace Tests\Internal;

use Lsr\Scheduler\Lifecycle\SchedulerLifecycleHookInterface;
use Lsr\Scheduler\Lifecycle\SchedulerLifecycleScopeInterface;
use Throwable;

final class RecordingSchedulerLifecycleHook implements SchedulerLifecycleHookInterface
{
    /** @var list<array{kind: string, name: string}> */
    public array $begins = [];
    /** @var list<int|null> */
    public array $exitCodes = [];
    /** @var list<Throwable> */
    public array $exceptions = [];

    public function begin(string $kind, string $name): SchedulerLifecycleScopeInterface {
        $this->begins[] = compact('kind', 'name');
        return new RecordingSchedulerLifecycleScope($this);
    }
}
