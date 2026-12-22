<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Database;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLSchemaManager;

/**
 * Schema-per-tenant manager. Identical to stancl's PostgreSQLSchemaManager except
 * schema creation is idempotent (`IF NOT EXISTS`), so re-provisioning a tenant can
 * never fail mid-loop (Sprint 1 DoD / Arch §4.3).
 *
 * search_path stays scoped to the tenant schema only (inherited) — strict isolation,
 * and the tenant's own `migrations` table never collides with the central one.
 */
final class TenantSchemaManager extends PostgreSQLSchemaManager
{
    public function createDatabase(TenantWithDatabase $tenant): bool
    {
        return $this->database()->statement(
            "CREATE SCHEMA IF NOT EXISTS \"{$tenant->database()->getName()}\""
        );
    }
}
