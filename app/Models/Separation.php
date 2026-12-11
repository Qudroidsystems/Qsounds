<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A song split into stems for a user (see App\Jobs\SeparateStems). */
class Separation extends Model
{
    public const QUEUED = 'queued';
    public const RUNNING = 'running';
    public const DONE = 'done';
    public const FAILED = 'failed';

    protected $fillable = ['user_id', 'title', 'source_path', 'stem_count', 'status', 'job_id', 'bpm', 'song_key', 'chords', 'duration_ms', 'stems', 'error'];

    protected function casts(): array
    {
        return [
            'stems'       => 'array',
            'chords'      => 'array',
            'bpm'         => 'float',
            'duration_ms' => 'integer',
            'stem_count'  => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function progress(): ?JobProgress
    {
        return $this->job_id ? JobProgress::where('job_id', $this->job_id)->first() : null;
    }

    /** The folder of this separation on the private disk. */
    public function folder(): string
    {
        return 'separations/' . $this->id;
    }

    public function deleteFiles(): void
    {
        Storage::disk('local')->deleteDirectory($this->folder());
    }

    /** As the apps see it. Stem files are fetched with the user's token from the url given. */
    public function toApi(): array
    {
        $p = $this->progress();

        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'stem_count'  => $this->stem_count,
            'status'      => $this->status === self::QUEUED || $this->status === self::RUNNING ? 'processing' : $this->status,
            'progress'    => $this->status === self::DONE ? 100 : (int) ($p?->progress ?? 0),
            'message'     => $p?->message ?? ($this->status === self::QUEUED ? 'Waiting in the queue' : null),
            'bpm'         => $this->bpm,
            'key'         => $this->song_key,
            'chords'      => $this->status === self::DONE ? ($this->chords ?? []) : [],
            'duration_ms' => $this->duration_ms,
            'error'       => $this->status === self::FAILED ? ($this->error ?: 'The song could not be separated.') : null,
            'stems'       => $this->status !== self::DONE ? [] : array_map(fn ($s) => [
                'name'   => $s['name'],
                'format' => $s['format'] ?? 'mp3',
                'peaks'  => $s['peaks'] ?? [],
                'url'    => '/separations/' . $this->id . '/stems/' . rawurlencode($s['name']),
            ], $this->stems ?? []),
            'created_at'  => optional($this->created_at)->toIso8601String(),
        ];
    }
}
