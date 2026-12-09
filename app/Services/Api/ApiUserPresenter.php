<?php

namespace App\Services\Api;

use App\Models\User;

/** The signed-in user as the apps see it. */
class ApiUserPresenter
{
    public static function present(User $user): array
    {
        return [
            'id'                   => $user->id,
            'name'                 => $user->name,
            'email'                => $user->email,
            'phone_number'         => $user->phone_number,
            'avatar_url'           => $user->avatar_url,
            'roles'                => $user->getRoleNames()->values(),
            'is_admin'             => $user->isAdmin(),
            'must_change_password' => (bool) $user->must_change_password,
            'email_verified'       => $user->email_verified_at !== null,
            'created_at'           => optional($user->created_at)->toIso8601String(),
        ];
    }
}
