<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dashboards — one container per scope (ERD §5.E). `scope_id` is polymorphic (points at an
 * activity/process/department/management_system depending on `scope_type`, NULL for company) so
 * it carries no FK. UNIQUE(scope_type, scope_id) gives one dashboard per scoped entity; because
 * NULLs are distinct in a composite UNIQUE, a partial UNIQUE on `scope_type = 'company'` enforces
 * the single company-wide dashboard. The drag-and-drop layout + per-scope resolution land in
 * Sprint 10 (R-9); this sprint only creates the table.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE dashboards (
                id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                scope_type scope_type   NOT NULL,
                scope_id   bigint       NULL,
                name       varchar(150) NOT NULL,
                settings   jsonb        NOT NULL DEFAULT '{}',
                created_at timestamptz  NULL,
                updated_at timestamptz  NULL,
                UNIQUE (scope_type, scope_id)
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX dashboards_company_unique ON dashboards (scope_type) WHERE scope_type = 'company'
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS dashboards');
    }
};
