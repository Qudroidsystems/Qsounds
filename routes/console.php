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

// Songs from a device whose stems never finished uploading: drop them after two days.
Schedule::call(function () {
    \App\Models\Separation::where('status', \App\Models\Separation::UPLOADING)
        ->where('updated_at', '<', now()->subDays(2))
        ->each(function ($s) { $s->deleteFiles(); $s->delete(); });
})->daily()->name('qsounds:prune-stale-uploads');

// What this server can do with audio: Demucs, ffmpeg, a queue worker.
\Illuminate\Support\Facades\Artisan::command('qsounds:audio-check', function (\App\Services\Audio\ServerAudio $audio) {
    $audio->refresh();
    $s = $audio->status();
    $this->table(['Check', 'Result'], [
        ['Mode (QSOUNDS_SERVER_SEPARATION)', $s['mode']],
        ['Demucs (' . config('services.audio.demucs') . ')', $s['demucs'] ? 'found' : 'missing'],
        ['ffmpeg (' . config('services.audio.ffmpeg') . ')', $s['ffmpeg'] ? 'found' : 'missing'],
        ['Queue worker (last 5 min)', $s['worker'] ? 'running' : 'not seen'],
        ['Songs split on this server', $s['separation'] ? 'yes' : 'no: ' . $s['reason']],
    ]);
    return 0;
})->purpose('Check whether this server can split songs into stems');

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
