<?php

declare(strict_types=1);

use App\Modules\Tenancy\Jobs\ProvisionTenantJob;
use App\Modules\Tenancy\Models\Domain;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

function tenantEnumCount(string $schema): int
{
    return (int) DB::selectOne(
        "SELECT count(*)::int AS c FROM pg_type t
         JOIN pg_namespace n ON n.oid = t.typnamespace
         WHERE n.nspname = ? AND t.typtype = 'e'",
        [$schema]
    )->c;
}

it('creates the tenant schema and runs all tenant migrations', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    // The PostgreSQL schema exists.
    $schemaExists = DB::selectOne(
        'SELECT 1 AS x FROM pg_namespace WHERE nspname = ?',
        [$tenant->schema_name]
    );
    expect($schemaExists)->not->toBeNull()
        ->and($tenant->schema_name)->toBe('tenant_acme');

    // All 20 tenant enums (ERD §3) were created inside that schema
    // (17 base + Sprint 17's comment_author_kind + note_status + Activity Scheduling's schedule_frequency).
    expect(tenantEnumCount('tenant_acme'))->toBe(20);

    // The tenant's own migrations table records the tenant migrations.
    tenancy()->initialize($tenant);
    $migrations = DB::table('migrations')->pluck('migration')->all();
    tenancy()->end();

    expect($migrations)->toContain('2026_06_02_000002_create_tenant_enums');
});

it('is idempotent — re-provisioning never duplicates or errors', function () {
    $first = $this->provision('Acme Manufacturing', 'acme');
    $second = $this->provision('Acme Manufacturing', 'acme');

    expect($second->id)->toBe($first->id)
        ->and(Tenant::query()->count())->toBe(1)
        ->and(Domain::query()->count())->toBe(1);

    // Running the provisioning job again is safe (schema + migrations unchanged).
    (new ProvisionTenantJob($first))->handle();

    expect(tenantEnumCount('tenant_acme'))->toBe(20);
});
