<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Psr\Container\NotFoundExceptionInterface;

/** @internal */
final class ScheduleNotFoundException extends \InvalidArgumentException implements NotFoundExceptionInterface
{
}
