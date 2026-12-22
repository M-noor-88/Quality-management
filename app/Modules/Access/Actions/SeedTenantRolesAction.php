<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\RoleSlug;
use App\Modules\Access\Models\Role;

/**
 * Seeds the 5 fixed roles with their exact permission sets (ERD §11) inside the current
 * tenant schema. Idempotent (firstOrCreate by slug) so it is safe to re-run on every
 * provision. Called from ProvisionTenantJob.
 */
final class SeedTenantRolesAction
{
    public function execute(): void
    {
        foreach (RoleSlug::cases() as $slug) {
            Role::query()->firstOrCreate(
                ['slug' => $slug->value],
                ['name' => $slug->label(), 'permissions' => $slug->permissions()],
            );
        }
    }
}
