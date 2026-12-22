<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Actions\SeedTenantRolesAction;
use App\Modules\Access\Enums\RoleSlug;
use App\Modules\Access\Models\Role;
use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Str;

/**
 * Creates the first org admin for a tenant from the Platform Console (closes the Sprint-2
 * gap now that the tenant `users`/`roles` tables exist). Runs inside the tenant schema:
 * ensures roles are seeded, then creates an `admin`-role user with a one-time temp password
 * (returned for the platform user to relay — Phase 1 has no outbound mail). Audited centrally.
 *
 * @return array{email: string, password: string}
 */
final class CreateOrgAdminAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function execute(
        Tenant $tenant,
        string $name,
        string $email,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): array {
        $password = Str::password(16);

        $tenant->run(function () use ($name, $email, $password): void {
            app(SeedTenantRolesAction::class)->execute();

            $adminRoleId = (int) Role::query()->where('slug', RoleSlug::Admin->value)->value('id');

            app(CreateUserAction::class)->execute($name, $email, $password, $adminRoleId);
        });

        $this->audit->execute(
            PlatformAuditAction::CreatedAdmin,
            $actor?->id,
            $tenant->id,
            ['email' => $email],
            $ip,
        );

        return ['email' => $email, 'password' => $password];
    }
}
