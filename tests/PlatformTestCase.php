<?php

declare(strict_types=1);

namespace Tests;

use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Support\Facades\DB;

/**
 * Base case for Platform Console tests. Extends the tenancy case (real PostgreSQL,
 * per-test schema cleanup) and additionally clears the central platform tables.
 *
 * Order matters: `platform_audit_logs` is TRUNCATEd first (TRUNCATE bypasses the
 * append-only row trigger that would otherwise block the FK SET-NULL update when the
 * referenced tenants are deleted in the parent reset).
 */
abstract class PlatformTestCase extends TenancyTestCase
{
    protected function resetTenancy(): void
    {
        // End tenancy first so the central tables below resolve on the central
        // connection (a leaked tenant context would otherwise misroute these).
        tenancy()->end();

        DB::statement('TRUNCATE platform_audit_logs');
        DB::table('consultant_assignments')->delete();
        DB::table('leads')->delete();

        parent::resetTenancy();

        DB::table('platform_users')->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function superAdmin(array $attributes = []): PlatformUser
    {
        return PlatformUser::query()->create([
            'name' => 'Super Admin',
            'email' => 'super@qms.test',
            'password' => 'password',
            'role' => PlatformRole::SuperAdmin,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function consultant(array $attributes = []): PlatformUser
    {
        return PlatformUser::query()->create([
            'name' => 'Consultant',
            'email' => 'consultant@qms.test',
            'password' => 'password',
            'role' => PlatformRole::Consultant,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    protected function actingAsPlatform(PlatformUser $user): static
    {
        return $this->actingAs($user, 'platform');
    }
}
