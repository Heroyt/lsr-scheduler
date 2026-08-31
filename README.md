# LSR Scheduler

Nette DI integration for the standalone [Symfony Scheduler](https://symfony.com/doc/current/scheduler.html).
Scheduled jobs are application services, so their definitions and timing ship in the same repository and deployment as the application.

## Installation

```shell
composer require lsr/scheduler
```

Register the extension in the application DI configuration:

```neon
extensions:
	scheduler: Lsr\Scheduler\Di\SchedulerExtension
```

Define a job service and its schedule:

```neon
services:
	- App\Tasks\DeleteExpiredSessionsJob

scheduler:
	sleep: 1000000
	processOnlyLastMissedRun: true
	jobs:
		delete-expired-sessions:
			cron: '0 * * * *'
			timezone: Europe/Prague
			task: @App\Tasks\DeleteExpiredSessionsJob
```

Each job implements `SchedulerJobInterface`:

```php
<?php

declare(strict_types=1);

namespace App\Tasks;

use Lsr\Scheduler\SchedulerJobContext;
use Lsr\Scheduler\SchedulerJobInterface;

final readonly class DeleteExpiredSessionsJob implements SchedulerJobInterface
{
	public function run(SchedulerJobContext $context): void
	{
		// Delete expired sessions or dispatch asynchronous work.
	}
}
```

Use `every` instead of `cron` for interval-based jobs. Exactly one trigger must be configured:

```neon
scheduler:
	jobs:
		refresh-stats:
			every: '30 seconds'
			from: now
			until: '3000-01-01'
			task: @App\Tasks\RefreshStatsJob
```

The extension registers the `scheduler:run` command for `lsr/console`. Run it as a long-lived process:

```shell
php bin/console scheduler:run
```

## Diagnose schedules

The extension also registers Symfony Scheduler's `debug:scheduler` command. It lists every configured job and attributed command with its trigger, provider name, and next run:

```shell
php bin/console debug:scheduler
```

Pass `--date='2026-01-01 00:00:00 UTC'` to calculate next runs from a fixed time. Pass `--all` to include recurring messages whose trigger has terminated. The integration exposes its single schedule under Symfony's conventional `default` name.

For RoadRunner, supervise the command as a service alongside the application workers:

```yaml
service:
  scheduler:
    command: php bin/console scheduler:run
    process_num: 1
    remain_after_exit: true
    restart_sec: 5
```

## Persistent state and locking

Symfony Scheduler can remember the last run and prevent multiple replicas from processing the same schedule. Install compatible Symfony Cache and Lock implementations, define their services, then reference them:

```neon
scheduler:
	state: @scheduler.cache
	lock: @scheduler.lock
```

The lock service must implement `Symfony\Component\Lock\LockInterface`; the state service must implement `Symfony\Contracts\Cache\CacheInterface`. If multiple containers run the scheduler, both services must use shared storage.

Scheduled work should be idempotent. Long-running or retryable work is usually best dispatched to RoadRunner jobs from the scheduled job service.

## Scheduling console commands

Console commands registered as DI services can schedule themselves with Symfony Scheduler's repeatable attributes. The scheduler extension discovers them during DI compilation, just like `lsr/console` discovers `AsCommand`:

```php
<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Scheduler\Attribute\AsCronTask;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(name: 'sessions:delete-expired')]
#[AsCronTask('0 * * * *', timezone: 'Europe/Prague')]
#[AsPeriodicTask('15 minutes', arguments: ['--batch-size' => 500])]
final class DeleteExpiredSessionsCommand extends Command
{
	// Normal Symfony Console command implementation.
}
```

Both attributes are repeatable. Their `arguments` value may be a Symfony `ArrayInput`-style array or a command-line string:

```php
#[AsCronTask('0 3 * * *', arguments: ['tenant' => 'main', '--force' => true])]
#[AsCronTask('0 4 * * *', arguments: 'archive --limit=500')]
```

Scheduled commands run non-interactively in the scheduler process. A non-zero exit code fails the scheduler run so the supervising process can report and restart it. The standalone integration supports the default schedule, command arguments, timezones, intervals, and jitter; Symfony Messenger transports and method-based task attributes are intentionally not supported.
