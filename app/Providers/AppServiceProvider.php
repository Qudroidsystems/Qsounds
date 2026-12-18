<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Signed-in API calls: per user, else per IP.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        // Sign-in, sign-up and password reset: per IP.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // A queue worker is running: the apps may send songs here to be separated.
        // Workers started with --max-time under the separation timeout (the cron fallback) don't count.
        Queue::looping(function () {
            $maxTime = 0;
            foreach ($_SERVER['argv'] ?? [] as $arg) {
                if (str_starts_with($arg, '--max-time=')) $maxTime = (int) substr($arg, 11);
            }
            if ($maxTime === 0 || $maxTime >= 1800) \App\Services\Audio\ServerAudio::workerSeen();
        });
    }
}
