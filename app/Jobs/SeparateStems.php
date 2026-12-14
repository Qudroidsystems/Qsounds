<?php

namespace App\Jobs;

use App\Models\JobProgress;
use App\Models\Separation;
use App\Notifications\SeparationFinished;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Splits a song into stems with Demucs, then measures what the apps need:
 * a waveform outline per stem (ffmpeg), and the tempo and key (scripts/analyze.py, if librosa is installed).
 *
 * Needs on the server: `pip install demucs` and ffmpeg (DEMUCS_BIN, FFMPEG_BIN in .env),
 * and a permanent queue worker: a song takes from under a minute (GPU) to several minutes (CPU).
 */
class SeparateStems implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;
    public int $tries = 1;

    public function __construct(public int $separationId) {}

    public function handle(): void
    {
        $sep = Separation::find($this->separationId);
        if (!$sep) return;
        $job = $sep->progress();
        $disk = Storage::disk('local');

        try {
            $sep->update(['status' => Separation::RUNNING]);
            $job?->running('Separating stems', 5);

            $source = $disk->path($sep->source_path);
            $out = $disk->path($sep->folder() . '/demucs');
            $model = $sep->stem_count === 6 ? 'htdemucs_6s' : 'htdemucs';
            $cmd = [config('services.audio.demucs'), '-n', $model, '--mp3', '--mp3-bitrate', '192', '-o', $out];
            if ($sep->stem_count === 2) {
                array_push($cmd, '--two-stems', 'vocals');
            }
            $cmd[] = $source;

            $result = Process::timeout(1700)->run($cmd, function (string $type, string $output) use ($job) {
                // Demucs prints a progress bar ("…| 45%|…"): pass it on, scaled to 5–80 %.
                if ($job && preg_match_all('/(\d{1,3})%\|/', $output, $m)) {
                    $pct = (int) end($m[1]);
                    $job->step(5 + (int) round($pct * 0.75), 'Separating stems');
                }
            });
            if ($result->failed()) {
                $why = trim($result->errorOutput()) ?: trim($result->output()) ?: 'exit code ' . $result->exitCode() . ' (is DEMUCS_BIN installed?)';
                throw new \RuntimeException('Demucs failed: ' . mb_substr($why, -800));
            }

            // Demucs writes {out}/{model}/{song name}/{stem}.mp3
            $files = glob($out . '/' . $model . '/*/*.mp3') ?: [];
            if (!$files) throw new \RuntimeException('Demucs made no stems.');

            $job?->step(82, 'Drawing waveforms');
            $stems = [];
            $duration = 0;
            foreach ($files as $f) {
                $base = pathinfo($f, PATHINFO_FILENAME);
                $name = match ($base) {
                    'no_vocals' => 'Instrumental',
                    default     => ucfirst($base),
                };
                $rel = $sep->folder() . '/' . strtolower($name) . '.mp3';
                $disk->put($rel, file_get_contents($f));
                [$peaks, $ms] = $this->peaks($disk->path($rel));
                $duration = max($duration, $ms);
                $stems[] = ['name' => $name, 'path' => $rel, 'format' => 'mp3', 'peaks' => $peaks];
            }
            $disk->deleteDirectory($sep->folder() . '/demucs');

            $job?->step(92, 'Finding tempo, key and chords');
            // Chords are read from the harmonic stems (not drums or vocals).
            $harmonic = array_values(array_map(
                fn ($s) => $disk->path($s['path']),
                array_filter($stems, fn ($s) => !in_array(strtolower($s['name']), ['drums', 'vocals'], true))
            ));
            [$bpm, $key, $chords] = $this->analyze($source, $harmonic);

            $sep->update([
                'status'      => Separation::DONE,
                'stems'       => $stems,
                'duration_ms' => $duration,
                'bpm'         => $bpm,
                'song_key'    => $key,
                'chords'      => $chords,
                'error'       => null,
            ]);
            $job?->done(['separation_id' => $sep->id], 'Stems ready');
            $sep->user?->notify(new SeparationFinished($sep));
        } catch (\Throwable $e) {
            Log::error('Separation failed', ['id' => $sep->id, 'error' => $e->getMessage()]);
            $sep->update(['status' => Separation::FAILED, 'error' => 'The song could not be separated. Try another file or try again later.']);
            $job?->failed($e->getMessage());
            $sep->user?->notify(new SeparationFinished($sep));
        }
    }

    /**
     * The worker died or timed out mid-job (handle() never reached its catch): don't leave the song "processing" forever.
     */
    public function failed(?\Throwable $e): void
    {
        $sep = Separation::find($this->separationId);
        if (!$sep || $sep->status === Separation::DONE) return;
        $sep->update(['status' => Separation::FAILED, 'error' => 'The song could not be separated. Try another file or try again later.']);
        $sep->progress()?->failed($e?->getMessage() ?: 'Stopped');
    }

    /**
     * 800 loudness points (0–1) of an audio file, and its length in ms.
     * ffmpeg decodes to mono 16-bit at 4 kHz, which is plenty for a picture.
     */
    protected function peaks(string $file, int $count = 800): array
    {
        $rate = 4000;
        $r = Process::timeout(300)->run([config('services.audio.ffmpeg'), '-v', 'quiet', '-i', $file, '-ac', '1', '-ar', (string) $rate, '-f', 's16le', '-']);
        $raw = $r->successful() ? $r->output() : '';
        $n = intdiv(strlen($raw), 2);
        if ($n === 0) return [[], 0];

        $samples = unpack('s*', $raw);
        $per = max(1, intdiv($n, $count));
        $out = [];
        $max = 1;
        for ($b = 0; $b < $count; $b++) {
            $from = (int) floor($b * $n / $count) + 1;
            $m = 0;
            for ($i = $from; $i < $from + $per && $i <= $n; $i++) {
                $v = abs($samples[$i]);
                if ($v > $m) $m = $v;
            }
            $out[] = $m;
            if ($m > $max) $max = $m;
        }

        return [array_map(fn ($v) => round($v / $max, 3), $out), (int) round($n / $rate * 1000)];
    }

    /**
     * Tempo, key and chords with scripts/analyze.py (librosa). Chords come from [$harmonic] stems
     * when given. Missing tools just give nulls (the apps can then find chords on the device).
     */
    protected function analyze(string $file, array $harmonic = []): array
    {
        $script = base_path('scripts/analyze.py');
        if (!is_file($script)) return [null, null, null];
        $r = Process::timeout(600)->run([config('services.audio.python'), $script, $file, ...$harmonic]);
        if (!$r->successful()) return [null, null, null];
        $j = json_decode(trim($r->output()), true);
        if (!is_array($j)) return [null, null, null];

        $chords = [];
        foreach ($j['chords'] ?? [] as $c) {
            if (is_array($c) && count($c) >= 3) $chords[] = [round((float) $c[0], 2), round((float) $c[1], 2), mb_substr((string) $c[2], 0, 8)];
        }

        return [isset($j['bpm']) ? round((float) $j['bpm'], 1) : null, $j['key'] ?? null, $chords ?: null];
    }
}
