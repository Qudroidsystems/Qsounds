<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The signed-in user's page: profile, password, signed-in devices and recent stems. */
class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('site.account', [
            'me'          => $user,
            'devices'     => $user->tokens()->latest('last_used_at')->get(),
            'separations' => $this->safe(fn () => $user->separations()->latest()->limit(8)->get()),
            'patterns'    => $this->safe(fn () => $user->patterns()->count(), 0),
            'social'      => $this->safe(fn () => $user->socialAccounts()->pluck('provider')->all(), []),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'         => 'required|string|max:120',
            'email'        => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => 'nullable|string|max:30',
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));

        $user->fill($data)->save();

        return back()->with('notice', 'Your details have been saved.');
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => $user->must_change_password ? 'nullable' : 'required|string',
            'password'         => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if (!$user->must_change_password && !Hash::check((string) $request->current_password, $user->password)) {
            return redirect()->to(route('account') . '#password')->withErrors(['current_password' => 'Your current password is not right.']);
        }

        $user->forceFill(['password' => $request->password, 'must_change_password' => false])->save();

        return redirect()->to(route('account') . '#password')->with('notice', 'Your password has been changed.');
    }

    public function signOutDevice(Request $request, int $token)
    {
        $t = $request->user()->tokens()->whereKey($token)->firstOrFail();
        $request->user()->devices()->where('token_id', $t->id)->delete();
        $t->delete();

        return redirect()->to(route('account') . '#devices')->with('notice', 'That device has been signed out.');
    }

    protected function safe(callable $fn, $default = null)
    {
        try { return $fn(); } catch (\Throwable) { return $default ?? collect(); }
    }
}
