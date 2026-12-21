<?php

namespace App\Services\Audio;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;

/**
 * What this server can do with audio, so the apps know where to split a song:
 * here (Demucs + ffmpeg + a permanent queue worker) or on the player's own computer.
 *
 * QSOUNDS_SERVER_SEPARATION in .env: "auto" (default) checks the tools and the worker,
 * "on" always accepts songs, "off" always sends players to on-device separation.
 */
class ServerAudio
{
    /** A queue worker that has not looped for this long is taken as stopped. */
    public const WORKER_STALE_SECONDS = 300;

    protected const TOOLS_CACHE_KEY = 'qsounds.audio.tools';
    public const WORKER_CACHE_KEY = 'qsounds.audio.worker_seen';

    /** Called on every loop of a queue worker (see AppServiceProvider). */
    public static function workerSeen(): void
    {
        Cache::put(self::WORKER_CACHE_KEY, time(), self::WORKER_STALE_SECONDS * 2);
    }

    /** @return array{separation: bool, mode: string, demucs: bool, ffmpeg: bool, worker: bool, reason: ?string} */
    public function status(): array
    {
        $mode = strtolower((string) config('qsounds.server_separation', 'auto'));
        $tools = $this->tools();
        $seen = (int) Cache::get(self::WORKER_CACHE_KEY, 0);
        $worker = $seen > 0 && time() - $seen <= self::WORKER_STALE_SECONDS;

        $reason = null;
        if ($mode === 'off') {
            $ok = false;
            $reason = 'Stem separation is turned off on this server.';
        } elseif ($mode === 'on') {
            $ok = true;
        } else {
            $ok = $tools['demucs'] && $tools['ffmpeg'] && $worker;
            $reason = match (true) {
                !$tools['demucs'] => 'Demucs is not installed on this server.',
                !$tools['ffmpeg'] => 'ffmpeg is not installed on this server.',
                !$worker          => 'No queue worker is running on this server.',
                default           => null,
            };
        }

        return [
            'separation' => $ok,
            'mode'       => $mode,
            'demucs'     => $tools['demucs'],
            'ffmpeg'     => $tools['ffmpeg'],
            'worker'     => $worker,
            'reason'     => $ok ? null : $reason,
        ];
    }

    public function canSeparate(): bool
    {
        return $this->status()['separation'];
    }

    /** Forget the cached tool check (after installing Demucs or ffmpeg). */
    public function refresh(): void
    {
        Cache::forget(self::TOOLS_CACHE_KEY);
    }

    /** Whether Demucs and ffmpeg run. Checked at most every 10 minutes: Demucs is slow to start. */
    protected function tools(): array
    {
        return Cache::remember(self::TOOLS_CACHE_KEY, 600, fn () => [
            'demucs' => $this->runs([config('services.audio.demucs'), '--help']),
            'ffmpeg' => $this->runs([config('services.audio.ffmpeg'), '-version']),
        ]);
    }

    protected function runs(array $cmd): bool
    {
        try {
            return Process::timeout(30)->run($cmd)->successful();
        } catch (\Throwable) {
            return false; // not installed, or proc_open is disabled on the host
        }
    }
}
