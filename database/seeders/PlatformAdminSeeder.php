<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Database\Seeder;

/**
 * Seeds a default platform super admin for local sign-in to the Platform Console.
 * Credentials (local only): admin@qms.test / password.
 */
class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = PlatformUser::query()->firstOrCreate(
            ['email' => 'admin@qms.test'],
            [
                'name' => 'QMS Super Admin',
                'password' => 'password',
                'role' => PlatformRole::SuperAdmin,
                'is_active' => true,
            ],
        );

        $this->command->info("Platform super admin ready: {$admin->email} (password: password).");
    }
}
