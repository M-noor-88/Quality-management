<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Per-tenant `settings` singleton (ERD §5.A). `CHECK (id = 1)` guarantees exactly one
 * row; the Setup Wizard (Sprint 13) reads/writes the step + activation columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE settings (
                id                 smallint    PRIMARY KEY DEFAULT 1 CHECK (id = 1),
                setup_current_step smallint    NOT NULL DEFAULT 1,
                setup_completed    boolean     NOT NULL DEFAULT false,
                activated_at       timestamptz NULL,
                logo_path          varchar(500) NULL,
                created_at         timestamptz NULL,
                updated_at         timestamptz NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS settings');
    }
};
