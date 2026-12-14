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

// Give an existing account the admin role (it can then open /admin on the website).
\Illuminate\Support\Facades\Artisan::command('qsounds:admin {email} {--remove : take the admin role away}', function (string $email) {
    \Spatie\Permission\Models\Role::findOrCreate(\App\Models\User::ROLE_ADMIN, 'web');
    $user = \App\Models\User::where('email', mb_strtolower(trim($email)))->first();
    if (!$user) {
        $this->error("No account with the e-mail {$email}. Create it on the website first.");
        return 1;
    }
    if ($this->option('remove')) {
        $user->removeRole(\App\Models\User::ROLE_ADMIN);
        $this->info("{$user->email} is no longer an admin.");
    } else {
        $user->assignRole(\App\Models\User::ROLE_ADMIN);
        $this->info("{$user->email} is now an admin: sign in on the website and open /admin.");
    }
    return 0;
})->purpose('Make an account an admin of the Qsounds dashboard');
