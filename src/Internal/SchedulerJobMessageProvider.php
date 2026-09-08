<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Lsr\Scheduler\SchedulerJobContext;
use Lsr\Scheduler\SchedulerJobInterface;
use Stringable;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Trigger\MessageProviderInterface;

/** @internal */
final readonly class SchedulerJobMessageProvider implements MessageProviderInterface, Stringable
{
    public function __construct(
        private string $id,
        private SchedulerJobInterface $job,
    ) {
    }

    /**
     * @return iterable<SchedulerJobMessage>
     */
    public function getMessages(MessageContext $context): iterable {
        yield new SchedulerJobMessage(
            $this->job,
            new SchedulerJobContext($this->id, $context->triggeredAt, $context->nextTriggerAt),
        );
    }

    public function getId(): string {
        return $this->id;
    }

    public function __toString(): string {
        return $this->id;
    }
}
