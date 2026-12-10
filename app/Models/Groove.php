<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A groove in the library: a pattern with how to play it. */
class Groove extends Model
{
    public const LEVELS = ['beginner', 'intermediate', 'advanced'];

    protected $fillable = ['slug', 'name', 'genre', 'difficulty', 'bpm', 'bpm_min', 'bpm_max', 'notes', 'pattern', 'is_published', 'sort'];

    protected function casts(): array
    {
        return [
            'pattern'      => 'array',
            'is_published' => 'boolean',
            'bpm'          => 'integer',
            'bpm_min'      => 'integer',
            'bpm_max'      => 'integer',
        ];
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function toApi(): array
    {
        return [
            'slug'       => $this->slug,
            'name'       => $this->name,
            'genre'      => $this->genre,
            'difficulty' => $this->difficulty,
            'bpm'        => $this->bpm,
            'bpm_min'    => $this->bpm_min,
            'bpm_max'    => $this->bpm_max,
            'notes'      => (string) $this->notes,
            'pattern'    => $this->pattern,
            'updated_at' => optional($this->updated_at)->toIso8601String(),
        ];
    }
}
