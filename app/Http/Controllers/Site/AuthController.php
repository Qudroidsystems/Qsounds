<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\ResetCodes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Signing in to the website with the same account the apps use (web session guard).
 * Password reset uses the same 6-digit e-mailed code as the apps.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('site.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:191', 'password' => 'required|string|max:200']);
        $creds = ['email' => mb_strtolower(trim($data['email'])), 'password' => $data['password']];

        if (!Auth::attempt($creds, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'That e-mail and password do not match an account.']);
        }

        $user = $request->user();
        if ($user->is_disabled) {
            Auth::logout();
            return back()->withInput($request->only('email'))->withErrors(['email' => 'This account has been disabled. Contact us if you think this is a mistake.']);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->must_change_password) {
            return redirect()->to(route('account') . '#password')->with('notice', 'Please choose a new password before you carry on.');
        }

        return redirect()->intended(route('account'));
    }

    public function showRegister()
    {
        return view('site.auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|max:191|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms'    => 'accepted',
        ], ['terms.accepted' => 'Please accept the terms and privacy policy.']);

        $user = User::create([
            'name'     => trim($data['name']),
            'email'    => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('account')->with('notice', 'Welcome to Qsounds, ' . $user->name . '. Sign in with this e-mail in the app on any device.');
    }

    public function showForgot()
    {
        return view('site.auth.forgot');
    }

    public function sendCode(Request $request)
    {
        $request->validate(['email' => 'required|email|max:191']);
        ResetCodes::send($request->email);

        return redirect()->route('password.reset', ['email' => $request->email])
            ->with('notice', 'If that e-mail has a Qsounds account, a 6-digit code is on its way. It lasts ' . ResetCodes::TTL_MINUTES . ' minutes.');
    }

    public function showReset(Request $request)
    {
        return view('site.auth.reset', ['email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email|max:191',
            'code'     => 'required|digits:6',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = ResetCodes::check($data['email'], $data['code']);
        if (!$user) {
            return back()->withInput($request->only('email'))->withErrors(['code' => 'That code is wrong or has expired. Request a new one.']);
        }

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $user->tokens()->delete();   // sign the apps out too
        $user->devices()->delete();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account')->with('notice', 'Your password has been changed. Sign in again in the apps with the new one.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
