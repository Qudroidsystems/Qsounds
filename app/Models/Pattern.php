<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user's drum pattern, synced from the apps (see Api\V1\SyncController). */
class Pattern extends Model
{
    use HasUuids;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = ['id', 'user_id', 'name', 'data', 'client_updated_at', 'deleted_at'];

    protected function casts(): array
    {
        return [
            'data'              => 'array',
            'client_updated_at' => 'datetime',
            'deleted_at'        => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** As the apps expect a change. */
    public function toSync(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'data'       => $this->data,
            'deleted'    => $this->deleted_at !== null,
            'updated_at' => $this->client_updated_at->toIso8601ZuluString('millisecond'),
        ];
    }
}
