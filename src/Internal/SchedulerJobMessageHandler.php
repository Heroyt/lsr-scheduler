<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

/** @internal */
final readonly class SchedulerJobMessageHandler
{
    public function __invoke(SchedulerJobMessage $message): void {
        $message->job->run($message->context);
    }
}
