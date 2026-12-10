<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Six-digit password reset codes, shared by the apps (API) and the website, so a code
 * asked for in one can be used in the other. Codes last 15 minutes, allow 5 tries and
 * can be sent at most once a minute per account.
 */
class ResetCodes
{
    public const TTL_MINUTES = 15;
    public const MAX_TRIES   = 5;

    /** E-mails a new code if the account exists and is active. Says nothing either way. */
    public static function send(string $email): void
    {
        $user = self::find($email);
        if (!$user || $user->is_disabled) return;
        if (Cache::has(self::key($user) . ':sent')) return; // one code a minute

        $code = (string) random_int(100000, 999999);
        Cache::put(self::key($user), ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(self::TTL_MINUTES));
        Cache::put(self::key($user) . ':sent', 1, now()->addMinute());

        try {
            $app = config('app.name');
            Mail::raw(
                "Your {$app} password reset code is {$code}.\n\nIt expires in " . self::TTL_MINUTES . " minutes. If you did not ask for this, you can ignore this e-mail.",
                fn ($m) => $m->to($user->email, $user->name)->subject("{$app} password reset code")
            );
        } catch (\Throwable $e) {
            Log::warning('Password reset code not sent', ['user' => $user->id, 'error' => $e->getMessage()]);
        }
    }

    /** The account when the code is right (and the code is used up), otherwise null. */
    public static function check(string $email, string $code): ?User
    {
        $user = self::find($email);
        if (!$user || $user->is_disabled) return null;

        $entry = Cache::get(self::key($user));
        if (!$entry || $entry['tries'] >= self::MAX_TRIES) return null;

        if (!Hash::check($code, $entry['hash'])) {
            $entry['tries']++;
            Cache::put(self::key($user), $entry, now()->addMinutes(self::TTL_MINUTES));
            return null;
        }

        Cache::forget(self::key($user));
        return $user;
    }

    protected static function find(string $email): ?User
    {
        return User::where('email', mb_strtolower(trim($email)))->first();
    }

    protected static function key(User $user): string
    {
        return 'pw_reset:' . $user->id;
    }
}
