<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Central `platform_metrics` — per-tenant rollups for the platform dashboard (ERD §4.5).
 * `standards_in_use` is denormalized from each tenant's `management_systems` so the
 * dashboard never has to UNION across tenant schemas (Arch §17.3). Filled by the
 * scheduled RefreshPlatformMetricsJob; PK = tenant_id (one row per tenant).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE platform_metrics (
                tenant_id        uuid        PRIMARY KEY REFERENCES tenants (id) ON DELETE CASCADE,
                users_count      int         NOT NULL DEFAULT 0,
                active_users_30d int         NOT NULL DEFAULT 0,
                storage_bytes    bigint      NOT NULL DEFAULT 0,
                dashboards_count int         NOT NULL DEFAULT 0,
                standards_in_use jsonb       NOT NULL DEFAULT '[]',
                last_activity_at timestamptz NULL,
                setup_completed  boolean     NOT NULL DEFAULT false,
                refreshed_at     timestamptz NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS platform_metrics');
    }
};
