<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Symfony\Component\Console\Command\Command;

/** @internal */
final readonly class ScheduledCommandMessage
{
    /**
     * @param array<string|int, mixed>|string|null $arguments
     */
    public function __construct(
        public Command $command,
        public array|string|null $arguments,
    ) {
    }
}
