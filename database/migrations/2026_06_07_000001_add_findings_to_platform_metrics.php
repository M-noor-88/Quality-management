<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 15 — enriches central `platform_metrics` (ERD §4.5) with the portfolio findings rollups the
 * curated platform dashboard needs: open / closed / overdue counts + a per-tenant closure rate.
 * Filled by RefreshPlatformMetricsJob (no cross-schema UNION — read per tenant, written centrally).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE platform_metrics
                ADD COLUMN IF NOT EXISTS findings_open    int          NOT NULL DEFAULT 0,
                ADD COLUMN IF NOT EXISTS findings_closed  int          NOT NULL DEFAULT 0,
                ADD COLUMN IF NOT EXISTS findings_overdue int          NOT NULL DEFAULT 0,
                ADD COLUMN IF NOT EXISTS closure_rate     numeric(5,2) NOT NULL DEFAULT 0
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE platform_metrics
                DROP COLUMN IF EXISTS findings_open,
                DROP COLUMN IF EXISTS findings_closed,
                DROP COLUMN IF EXISTS findings_overdue,
                DROP COLUMN IF EXISTS closure_rate
        SQL);
    }
};
