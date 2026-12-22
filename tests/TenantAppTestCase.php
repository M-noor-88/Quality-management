<?php

declare(strict_types=1);

namespace Tests;

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Base case for tenant-app tests. Provisions an `acme` tenant (which seeds the 5 roles +
 * settings) and provides helpers to create scoped tenant users and authenticate them on the
 * `web` guard. Also clears the central platform tables between tests (cross-guard tests use
 * them).
 */
abstract class TenantAppTestCase extends TenancyTestCase
{
    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->provision('Acme Manufacturing', 'acme');
    }

    protected function resetTenancy(): void
    {
        tenancy()->end();
        DB::statement('TRUNCATE platform_audit_logs');
        DB::table('platform_users')->delete();

        parent::resetTenancy();
    }

    protected function roleId(string $slug): int
    {
        return (int) $this->tenant->run(fn () => Role::query()->where('slug', $slug)->value('id'));
    }

    /**
     * Create a tenant user with the given role slug and department scope (in the acme schema).
     *
     * @param  list<int>  $departmentIds
     */
    protected function makeUser(
        string $slug,
        array $departmentIds = [],
        ?string $email = null,
        string $password = 'password',
    ): User {
        return $this->tenant->run(function () use ($slug, $departmentIds, $email, $password): User {
            $roleId = (int) Role::query()->where('slug', $slug)->value('id');

            return app(CreateUserAction::class)->execute(
                "Test {$slug}",
                $email ?? "{$slug}@acme.test",
                $password,
                $roleId,
                $departmentIds,
            );
        });
    }

    protected function actingAsTenant(User $user): static
    {
        return $this->actingAs($user, 'web');
    }
}
