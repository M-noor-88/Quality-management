<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Support\Str;

/**
 * Creates a consultant (a central `platform_users` row with the `consultant` role) from the Platform
 * Console — super-admin only (enforced at the request/controller). Generates a one-time temporary
 * password for the super admin to relay (Phase 1 has no outbound mail), mirroring the org-admin flow.
 * The consultant then signs into the same Console and is assigned to clients from each org's page.
 *
 * @return array{email: string, password: string}
 */
final class CreateConsultantAction
{
    public function execute(string $name, string $email): array
    {
        $password = Str::password(16);

        PlatformUser::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => PlatformRole::Consultant,
            'is_active' => true,
        ]);

        return ['email' => $email, 'password' => $password];
    }
}
