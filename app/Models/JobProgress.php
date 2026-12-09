<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Progress of a long background job (stem separation, beat detection, exports),
 * so the app can show a progress bar and pick up the result.
 *
 * status: pending → running → done | failed | cancelled
 */
class JobProgress extends Model
{
    use MassPrunable;

    protected $table = 'job_progress';

    public const PENDING   = 'pending';
    public const RUNNING   = 'running';
    public const DONE      = 'done';
    public const FAILED    = 'failed';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'job_id', 'user_id', 'type', 'status', 'progress', 'message', 'result', 'error',
        'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'progress'    => 'integer',
            'result'      => 'array',
            'started_at'  => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public static function start(?int $userId, string $type): self
    {
        return static::create([
            'job_id'  => (string) Str::uuid(),
            'user_id' => $userId,
            'type'    => $type,
            'status'  => self::PENDING,
        ]);
    }

    /** Finished jobs are deleted after 60 days (php artisan model:prune, daily). */
    public function prunable(): Builder
    {
        return static::whereNotNull('finished_at')->where('finished_at', '<', now()->subDays(60));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function running(?string $message = null, int $progress = 0): void
    {
        $this->update(['status' => self::RUNNING, 'progress' => $progress, 'message' => $message, 'started_at' => $this->started_at ?? now()]);
    }

    public function step(int $progress, ?string $message = null): void
    {
        $this->update(array_filter(['progress' => max(0, min(100, $progress)), 'message' => $message], fn ($v) => $v !== null));
    }

    public function done(array $result = [], ?string $message = null): void
    {
        $this->update(['status' => self::DONE, 'progress' => 100, 'result' => $result, 'message' => $message, 'finished_at' => now()]);
    }

    public function failed(string $error): void
    {
        $this->update(['status' => self::FAILED, 'error' => mb_substr($error, 0, 2000), 'finished_at' => now()]);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::DONE, self::FAILED, self::CANCELLED], true);
    }

    /** What the app sees. */
    public function toApi(): array
    {
        return [
            'job_id'      => $this->job_id,
            'type'        => $this->type,
            'status'      => $this->status,
            'progress'    => (int) $this->progress,
            'message'     => $this->message,
            'result'      => $this->result,
            'error'       => $this->error,
            'created_at'  => optional($this->created_at)->toIso8601String(),
            'finished_at' => optional($this->finished_at)->toIso8601String(),
        ];
    }
}
