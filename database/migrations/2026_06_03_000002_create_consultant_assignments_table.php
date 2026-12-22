<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Central `consultant_assignments` — which consultant serves which client (M:N, ERD §4.4).
 * Composite PK; both sides CASCADE so an assignment vanishes with either party.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE consultant_assignments (
                platform_user_id bigint      NOT NULL REFERENCES platform_users (id) ON DELETE CASCADE,
                tenant_id        uuid        NOT NULL REFERENCES tenants (id)        ON DELETE CASCADE,
                created_at       timestamptz NULL,
                PRIMARY KEY (platform_user_id, tenant_id)
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS consultant_assignments');
    }
};
