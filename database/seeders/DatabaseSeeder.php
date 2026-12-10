<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /** Roles, the starter groove library, and the first admin from ADMIN_* in .env. Safe to run again. */
    public function run(): void
    {
        Role::findOrCreate(User::ROLE_ADMIN, 'web');
        $this->call(GrooveSeeder::class);

        $email = env('ADMIN_EMAIL');
        if (!$email) {
            $this->command?->warn('ADMIN_EMAIL is not set in .env: no admin account created.');
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(14);
        $admin = User::firstOrCreate(
            ['email' => mb_strtolower($email)],
            ['name' => env('ADMIN_NAME', 'Qsounds Admin'), 'password' => $password, 'email_verified_at' => now()]
        );
        if ($admin->wasRecentlyCreated) {
            $admin->forceFill(['must_change_password' => true])->save();
            $this->command?->info("Admin created: {$admin->email}" . (env('ADMIN_PASSWORD') ? '' : " (password: {$password})"));
        }
        $admin->assignRole(User::ROLE_ADMIN);
    }
}
