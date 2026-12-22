<?php

declare(strict_types=1);

namespace Tests;

use App\Modules\Tenancy\Actions\ProvisionTenantAction;
use App\Modules\Tenancy\Models\Standard;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Base case for tenancy tests. Runs on the real PostgreSQL `qms_testing` database
 * (schemas can't be exercised on sqlite). Avoids RefreshDatabase because CREATE
 * SCHEMA is DDL — instead it migrates the central schema once and drops tenant
 * schemas + clears central tenant/domain rows between tests for isolation.
 */
abstract class TenancyTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate', ['--force' => true]);
        $this->resetTenancy();
    }

    protected function tearDown(): void
    {
        $this->resetTenancy();

        parent::tearDown();
    }

    protected function resetTenancy(): void
    {
        tenancy()->end();
        $this->dropTenantSchemas();
        DB::table('domains')->delete();
        DB::table('tenants')->delete();
        $this->resetStandards();
    }

    /** Restore the central standards catalog to its seeded baseline, so catalog tests don't leak. */
    protected function resetStandards(): void
    {
        DB::table('standards')->delete();
        DB::table('standards')->insert(
            collect(Standard::DEFAULTS)->values()->map(fn (string $name, int $i): array => [
                'name' => $name,
                'is_active' => true,
                'sort_order' => $i,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all(),
        );
    }

    protected function dropTenantSchemas(): void
    {
        foreach (DB::select("SELECT nspname FROM pg_namespace WHERE nspname ~ '^tenant_'") as $row) {
            DB::statement('DROP SCHEMA IF EXISTS "'.$row->nspname.'" CASCADE');
        }
    }

    protected function provision(string $name, string $slug): Tenant
    {
        return app(ProvisionTenantAction::class)->execute($name, $slug, sync: true);
    }
}
