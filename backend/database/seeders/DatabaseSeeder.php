<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PlatformSettingsSeeder::class,
            SuperAdminSeeder::class,
        ]);

        // Run demo data seeder if in local/development environment
        if (app()->environment(['local', 'development', 'testing'])) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
