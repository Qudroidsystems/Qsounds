<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Players and admins: find an account, lock it, help with a password, make admins. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::query()
            ->withCount(['separations', 'patterns'])
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($request->query('show') === 'disabled', fn ($w) => $w->where('is_disabled', true))
            ->when($request->query('show') === 'admins', fn ($w) => $w->role(User::ROLE_ADMIN))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'q' => $q]);
    }

    public function show(User $user)
    {
        $user->loadCount(['separations', 'patterns']);

        return view('admin.users.show', [
            'user'        => $user,
            'devices'     => $user->tokens()->latest('last_used_at')->get(),
            'separations' => $user->separations()->latest()->limit(20)->get(),
            'social'      => $user->socialAccounts()->pluck('provider')->all(),
        ]);
    }

    public function disable(Request $request, User $user)
    {
        $this->notSelf($request, $user);
        $user->forceFill(['is_disabled' => true])->save();
        $user->tokens()->delete(); // the apps lose access at once

        return back()->with('notice', "{$user->email} is disabled and signed out everywhere.");
    }

    public function enable(User $user)
    {
        $user->forceFill(['is_disabled' => false])->save();

        return back()->with('notice', "{$user->email} can sign in again.");
    }

    public function admin(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            $this->notSelf($request, $user);
            $user->removeRole(User::ROLE_ADMIN);
            return back()->with('notice', "{$user->email} is no longer an admin.");
        }
        $user->assignRole(User::ROLE_ADMIN);

        return back()->with('notice', "{$user->email} is now an admin.");
    }

    /** A temporary password, shown once here; the player must choose their own after signing in. */
    public function temporaryPassword(Request $request, User $user)
    {
        $this->notSelf($request, $user);
        $password = Str::password(12, symbols: false);
        $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $user->tokens()->delete();

        return back()->with('notice', "Temporary password for {$user->email}: {$password} — give it to them privately. They choose their own when they sign in.");
    }

    public function signOutEverywhere(User $user)
    {
        $user->devices()->delete();
        $user->tokens()->delete();

        return back()->with('notice', "{$user->email} is signed out of every app.");
    }

    protected function notSelf(Request $request, User $user): void
    {
        if ($request->user()->is($user)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['user' => 'You cannot do that to your own account.']);
        }
    }
}
