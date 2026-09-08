<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Stringable;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Trigger\MessageProviderInterface;

/** @internal */
final readonly class ScheduledCommandMessageProvider implements MessageProviderInterface, Stringable
{
    /**
     * @param array<string|int, mixed>|string|null $arguments
     */
    public function __construct(
        private string $id,
        private Command $command,
        private array|string|null $arguments = null,
    ) {
    }

    /**
     * @return iterable<ScheduledCommandMessage>
     */
    public function getMessages(MessageContext $context): iterable {
        yield new ScheduledCommandMessage($this->command, $this->arguments);
    }

    public function getId(): string {
        return $this->id;
    }

    public function __toString(): string {
        return $this->id;
    }
}
