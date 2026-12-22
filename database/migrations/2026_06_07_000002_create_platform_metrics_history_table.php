<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 15 — central `platform_metrics_history`: a daily snapshot of each tenant's rollups so the
 * platform dashboard can chart **trends over time** (org/user growth, portfolio findings). The
 * current-state `platform_metrics` holds only one row per tenant; this is its time series. Written
 * once per tenant per day by RefreshPlatformMetricsJob (idempotent via UNIQUE(tenant_id, captured_on)).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE platform_metrics_history (
                id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                tenant_id        uuid        NOT NULL REFERENCES tenants (id) ON DELETE CASCADE,
                captured_on      date        NOT NULL,
                users_count      int         NOT NULL DEFAULT 0,
                active_users_30d int         NOT NULL DEFAULT 0,
                dashboards_count int         NOT NULL DEFAULT 0,
                findings_open    int         NOT NULL DEFAULT 0,
                findings_closed  int         NOT NULL DEFAULT 0,
                findings_overdue int         NOT NULL DEFAULT 0,
                storage_bytes    bigint      NOT NULL DEFAULT 0,
                setup_completed  boolean     NOT NULL DEFAULT false,
                UNIQUE (tenant_id, captured_on)
            )
        SQL);

        DB::statement('CREATE INDEX platform_metrics_history_captured_on_idx ON platform_metrics_history (captured_on)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS platform_metrics_history');
    }
};
