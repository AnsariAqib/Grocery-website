<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $legacy = User::where('email', 'admin@jaytulsi.com')->first();
        if ($legacy && ! User::where('email', 'admin@vizorafoods.com')->exists()) {
            $legacy->forceFill([
                'name' => 'Vizora Foods',
                'email' => 'admin@vizorafoods.com',
                'password' => 'Vizora@2026',
                'email_verified_at' => now(),
                'is_admin' => true,
            ])->save();

            return;
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@vizorafoods.com'],
            [
                'name' => 'Vizora Foods',
                'password' => 'Vizora@2026',
                'email_verified_at' => now(),
            ]
        );
        $admin->forceFill(['is_admin' => true])->save();
    }
}
