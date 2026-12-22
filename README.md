# LSR Scheduler

`lsr/scheduler` provides Nette DI integration for the standalone [Symfony Scheduler](https://symfony.com/doc/current/scheduler.html).
Scheduled jobs are application services, so their definitions and timing ship in the same repository and deployment as the application.

## Requirements

- PHP `>=8.4`.
- Nette DI `^3.2`, PSR Container `^2.0` and cron-expression `^3.6`.
- Symfony Console `^8|^7`, Scheduler `^8|^7.4` and Service Contracts `^3.0`.
- No PHP extensions are explicitly required by this package's manifest; dependencies may add platform requirements.
- An application-owned DI bootstrap and a supervised long-running scheduler process.
- `lsr/console` is suggested for loading the scheduler commands. Alternatively, register them in the application's Symfony Console application yourself.
- Persistent schedule state and locking require separately installed, compatible Symfony Cache and Lock implementations.

## Installation

```shell
composer require lsr/scheduler
```

## Configuration and jobs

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

## Job groups

Jobs run one after another in the scheduler process, so a long job delays the others. Give jobs a `group` and run one process per group to keep a time-critical job independent of a slow one:

```neon
scheduler:
	jobs:
		import-results:
			cron: '* * * * *'
			task: @App\Tasks\ImportResultsJob
			group: realtime
		sync-games:
			cron: '*/5 * * * *'
			task: @App\Tasks\SyncGamesJob
			group: background
```

```shell
php bin/console scheduler:run --group=realtime
php bin/console scheduler:run --group=background
```

`scheduler:run` without `--group` still runs every job, grouped or not, so a grouped job also runs in the plain process: run either the group processes or the plain one, never both, or the jobs run twice. With `--group`, only the jobs of that group run; scheduled console commands (`AsCronTask`, `AsPeriodicTask`) have no group and run only without `--group`. An unknown group fails with exit code 1. Each group keeps its own state key, so processes may share `state`. The configured `lock` is one lock shared by every group schedule: with groups, jobs of different groups would exclude each other, so do not combine `lock` with groups. Supervise each group as its own RoadRunner `service`. `SchedulerGroupRunnerInterface` extends the runner interface with `runGroup()` for custom integrations.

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

## Integration reference

The configuration schema and command discovery are defined in [SchedulerExtension](src/Di/SchedulerExtension.php). Job services implement [SchedulerJobInterface](src/SchedulerJobInterface.php); [SchedulerJobContext](src/SchedulerJobContext.php) exposes the job ID, scheduled execution time and optional next scheduled time. `sleep` is the scheduler's polling sleep in microseconds.

The examples above illustrate application-owned job and command definitions: replace their bodies with the application's actual work and define any shown command arguments/options. `bin/console` is the application's entry point, not an executable installed by this package.

`SchedulerRunnerInterface` provides `run()` and `stop()` for custom process integration. The bundled command requests a stop on supported SIGINT/SIGTERM signals. Job and command lifecycle hooks are available in [src/Lifecycle](src/Lifecycle) for instrumentation.

## Development

CI runs the checks below on PHP 8.4 and 8.5. From a package checkout:

```shell
composer install --prefer-dist --no-interaction --no-progress
composer cs
vendor/bin/phpstan analyse --no-progress
vendor/bin/phpunit --no-coverage
```

`composer cs` checks coding style without changing files. Run `composer cs:fix` (or `composer cbf`) to apply PHP CS Fixer rules from [.php-cs-fixer.php](.php-cs-fixer.php).

The suite needs no external services or persistent cache/lock implementation. Install the DOM, mbstring, XML and XMLWriter extensions for PHPUnit. The `composer test` script enables Xdebug coverage; the CI command explicitly disables coverage collection.

## AI coding assistance

See [LSR Skills](https://github.com/Heroyt/lsr-skills) for AI agent skills for working with the LSR framework.

## License

Licensed under the [MIT License](LICENSE).
