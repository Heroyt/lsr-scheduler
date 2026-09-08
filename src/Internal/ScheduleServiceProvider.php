<?php

declare(strict_types=1);

namespace Lsr\Scheduler\Internal;

use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;

/**
 * @internal
 * @implements ServiceProviderInterface<ScheduleProviderInterface>
 */
final readonly class ScheduleServiceProvider implements ScheduleProviderInterface, ServiceProviderInterface
{
    private const string SCHEDULE_NAME = 'default';

    public function __construct(private Schedule $schedule) {
    }

    public function get(string $id): ScheduleProviderInterface {
        if ( ! $this->has($id)) {
            throw new ScheduleNotFoundException(sprintf('Schedule "%s" was not found.', $id));
        }

        return $this;
    }

    public function has(string $id): bool {
        return $id === self::SCHEDULE_NAME;
    }

    /**
     * @return array<string, class-string<ScheduleProviderInterface>>
     */
    public function getProvidedServices(): array {
        return [self::SCHEDULE_NAME => ScheduleProviderInterface::class];
    }

    public function getSchedule(): Schedule {
        return $this->schedule;
    }
}
