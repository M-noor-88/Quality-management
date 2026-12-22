<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 14 — adds the `home` value to the tenant `scope_type` enum (ERD §3) so the org's executive
 * landing page can own a singleton dashboard for its pinned widgets, mirroring the `company` board.
 * A partial-unique index enforces the single home dashboard (NULLs are distinct in the composite
 * UNIQUE(scope_type, scope_id), exactly like `company`).
 *
 * Runs OUTSIDE a transaction (`$withinTransaction = false`): `ALTER TYPE ... ADD VALUE` commits a new
 * enum label that cannot be referenced in the same transaction, and the partial index below references
 * `'home'` — so the value must be committed first.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        DB::statement("ALTER TYPE scope_type ADD VALUE IF NOT EXISTS 'home'");

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX IF NOT EXISTS dashboards_home_unique ON dashboards (scope_type) WHERE scope_type = 'home'
        SQL);
    }

    public function down(): void
    {
        // PostgreSQL cannot drop an enum value; only the index is reversible (the label stays).
        DB::statement('DROP INDEX IF EXISTS dashboards_home_unique');
    }
};
