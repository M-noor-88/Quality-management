<?php

use App\Modules\Structure\Jobs\SendActivityRemindersJob;
use App\Modules\Tenancy\Jobs\RefreshPlatformMetricsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Keep the platform dashboard rollups fresh (ERD §4.5).
Schedule::job(new RefreshPlatformMetricsJob)->hourly();

// Activity Scheduling — the daily compliance sweep: for every tenant, send reminders before a
// scheduled activity's deadline and overdue warnings after it (in-app, to the department). Idempotent,
// so once a day is enough. `activities:remind` runs the same sweep on demand (ops / testing).
Schedule::job(new SendActivityRemindersJob)->dailyAt('07:00');

Artisan::command('activities:remind', function (): void {
    dispatch_sync(new SendActivityRemindersJob);
    $this->info('Activity schedule reminders processed.');
})->purpose('Send activity schedule reminders & overdue warnings (all tenants)');

// Drain the queue on hosts without a long-running worker / Supervisor (e.g. cPanel). One system
// cron runs `schedule:run` every minute; this entry fires a short-lived worker that processes any
// pending jobs and exits the moment the queue is empty (`--stop-when-empty`). `--max-time=55` caps
// it well under the next tick, and `withoutOverlapping(5)` stops a slow batch from stacking. This is
// why a single cron entry is enough — the queue is driven by the scheduler, not a separate worker.
Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();
