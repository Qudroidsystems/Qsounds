<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\MobileDevice;
use App\Models\User;
use App\Services\Api\ApiUserPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;

/**
 * Accounts for the QsoundsXpro apps (Laravel Sanctum bearer tokens).
 *
 * Each device gets its own token, so signing out on one device does not sign
 * out the others. Disabled accounts are refused; a temporary password must be
 * changed before anything else (see EnsureApiUserActive).
 */
class AuthController extends ApiController
{
    protected const RESET_TTL_MINUTES = 15;
    protected const RESET_MAX_TRIES   = 5;

    protected const DEVICE_RULES = [
        'device_name' => 'nullable|string|max:120',
        'platform'    => 'nullable|in:android,ios,macos,windows,linux,web',
        'app_version' => 'nullable|string|max:30',
        'push_token'  => 'nullable|string|max:512',
    ];

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email:rfc|max:191|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ] + self::DEVICE_RULES, [
            'email.unique' => 'An account with this e-mail already exists. Sign in instead.',
        ]);

        $user = User::create([
            'name'     => trim($data['name']),
            'email'    => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
        ]);

        return $this->ok($this->session($user, $data), 'Account created.', 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|string|max:191',
            'password' => 'required|string|max:191',
        ] + self::DEVICE_RULES);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return $this->fail('The e-mail or password is not correct.', 422, 'invalid_credentials', [
                'email' => ['The e-mail or password is not correct.'],
            ]);
        }

        if ($user->is_disabled) {
            return $this->fail('This account has been disabled. Please contact Qsounds support.', 403, 'account_disabled');
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return $this->ok($this->session($user, $data), 'Signed in.');
    }

    public function me(Request $request)
    {
        return $this->ok(ApiUserPresenter::present($request->user()));
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name'         => 'sometimes|required|string|max:120',
            'phone_number' => 'sometimes|nullable|string|max:20',
        ]);

        $user = $request->user();
        $user->fill($data)->save();

        return $this->ok(ApiUserPresenter::present($user->fresh()), 'Profile updated.');
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            MobileDevice::where('token_id', $token->id)->delete();
            $token->delete();
        }

        return $this->ok(null, 'Signed out.');
    }

    /** Sign out of every device. */
    public function logoutAll(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->devices()->delete();

        return $this->ok(null, 'Signed out on all devices.');
    }

    /** Change password; also how a temporary password is replaced. */
    public function changePassword(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => $user->must_change_password ? 'nullable|string' : 'required|string',
            'password'         => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if (!$user->must_change_password && !Hash::check((string) $request->current_password, $user->password)) {
            return $this->fail('Your current password is not correct.', 422, 'invalid_current_password', [
                'current_password' => ['Your current password is not correct.'],
            ]);
        }

        $user->forceFill(['password' => $request->password, 'must_change_password' => false])->save();

        // Sign out the other devices; keep this one.
        $current = $user->currentAccessToken();
        $user->tokens()->when($current, fn ($q) => $q->where('id', '!=', $current->id))->delete();

        return $this->ok(ApiUserPresenter::present($user->fresh()), 'Password changed.');
    }

    /**
     * E-mails a 6-digit reset code. Always answers the same way, so the
     * endpoint cannot be used to find out which e-mails have accounts.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email|max:191']);
        $answer = $this->ok(null, 'If that e-mail has a Qsounds account, a reset code has been sent to it.');

        $user = User::where('email', mb_strtolower(trim($request->email)))->first();
        if (!$user || $user->is_disabled) return $answer;
        if (Cache::has($this->resetKey($user) . ':sent')) return $answer; // one code a minute

        $code = (string) random_int(100000, 999999);
        Cache::put($this->resetKey($user), ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(self::RESET_TTL_MINUTES));
        Cache::put($this->resetKey($user) . ':sent', 1, now()->addMinute());

        try {
            $app = config('app.name');
            Mail::raw(
                "Your {$app} password reset code is {$code}.\n\nIt expires in " . self::RESET_TTL_MINUTES . " minutes. If you did not ask for this, you can ignore this e-mail.",
                fn ($m) => $m->to($user->email, $user->name)->subject("{$app} password reset code")
            );
        } catch (\Throwable $e) {
            Log::warning('Password reset code not sent', ['user' => $user->id, 'error' => $e->getMessage()]);
        }

        return $answer;
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email|max:191',
            'code'     => 'required|digits:6',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ] + self::DEVICE_RULES);

        $wrong = fn () => $this->fail('That code is wrong or has expired. Request a new one.', 422, 'invalid_code', [
            'code' => ['That code is wrong or has expired. Request a new one.'],
        ]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();
        if (!$user || $user->is_disabled) return $wrong();

        $entry = Cache::get($this->resetKey($user));
        if (!$entry || $entry['tries'] >= self::RESET_MAX_TRIES) return $wrong();

        if (!Hash::check($data['code'], $entry['hash'])) {
            $entry['tries']++;
            Cache::put($this->resetKey($user), $entry, now()->addMinutes(self::RESET_TTL_MINUTES));
            return $wrong();
        }

        Cache::forget($this->resetKey($user));
        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $user->tokens()->delete();
        $user->devices()->delete();

        return $this->ok($this->session($user, $data), 'Your password has been reset.');
    }

    // ── helpers ─────────────────────────────────────────────────────────

    /** A new token for this device, and the device remembered for push. */
    protected function session(User $user, array $d): array
    {
        $token = $user->createToken(($d['device_name'] ?? null) ?: 'Qsounds app', ['*']);

        if (!empty($d['push_token'])) {
            MobileDevice::updateOrCreate(
                ['push_token' => $d['push_token']],
                [
                    'user_id'      => $user->id,
                    'token_id'     => $token->accessToken->id,
                    'platform'     => $d['platform'] ?? null,
                    'device_name'  => $d['device_name'] ?? null,
                    'app_version'  => $d['app_version'] ?? null,
                    'last_seen_at' => now(),
                ]
            );
        }

        return [
            'token'      => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user'       => ApiUserPresenter::present($user),
        ];
    }

    protected function resetKey(User $user): string
    {
        return 'pw_reset:' . $user->id;
    }
}
