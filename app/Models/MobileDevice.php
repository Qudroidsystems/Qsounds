<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A device signed in to the app, with its push (FCM) token. */
class MobileDevice extends Model
{
    protected $fillable = [
        'user_id', 'token_id', 'push_token', 'platform', 'device_name', 'app_version', 'last_seen_at',
    ];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
