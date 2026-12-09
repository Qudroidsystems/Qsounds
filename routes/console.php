<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduler — needs ONE cron job running every minute on the server:
|   * * * * * cd /path/to/qsounds && php artisan schedule:run >> /dev/null 2>&1
|
| Stem separation needs a permanent queue worker (Supervisor) because a job
| can run for minutes. The line below is only a fallback for light jobs on
| hosts without one.
*/
Schedule::command('queue:work --queue=default --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(5);

// Expired API tokens and old job records.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('model:prune')->daily();
