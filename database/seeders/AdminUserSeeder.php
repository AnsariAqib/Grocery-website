<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Makes sure an admin account exists — and never touches its password once
 * it does.
 *
 * The password used to be written here in plain text and re-applied on every
 * seed, which meant anyone who could read the repository could sign in to
 * the live panel, and a re-seed silently undid any password change. Now the
 * password comes from ADMIN_PASSWORD in .env, or a random one is generated
 * and printed once, and only for an account that is being created.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) env('ADMIN_EMAIL', 'admin@vizorafoods.com')));

        $existing = User::where('email', $email)->first();

        if ($existing) {
            // Existing admin: keep the flag right, leave the password alone.
            if (! $existing->is_admin) {
                $existing->forceFill(['is_admin' => true])->save();
            }

            return;
        }

        $password = (string) env('ADMIN_PASSWORD', '');
        $generated = false;

        if (strlen($password) < 10) {
            $password = Str::password(16);
            $generated = true;
        }

        $admin = User::create([
            'name' => 'Vizora Foods',
            'email' => $email,
            'password' => $password,
        ]);

        $admin->forceFill([
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        if ($generated) {
            $this->command?->warn("Admin account created: {$email}");
            $this->command?->warn("Generated password (shown once, change it after signing in): {$password}");
        }
    }
}
