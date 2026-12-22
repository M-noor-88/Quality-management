<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Central (default) seeder. Seeds the platform super admin; demo tenants are seeded
 * separately via `php artisan db:seed --class=DemoTenantsSeeder`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(PlatformAdminSeeder::class);
    }
}
