<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Content is managed from the admin panel. The demo-content seeders this
     * project started with belonged to another client's site and have been
     * removed; what is left sets up an empty VIZORA install.
     */
    public function run(): void
    {
        $this->call([
            // AdminUserSeeder::class,     // needs ADMIN_PASSWORD in .env, or prints a generated one
            // SettingsSeeder::class,      // every Site Settings key, with blank contact details
            // FaqSeeder::class,
            // CategoryBannerSeeder::class,
        ]);
    }
}
