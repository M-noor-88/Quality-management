<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Calculated fields — the formula-driven KPIs of an activity (ERD §5.D). `expression` is the
 * authored text; `parsed_ast` is its JSONB AST (evaluation never re-parses). `technical_name`
 * is unique within an activity (DB) and across fields + calculated_fields (app level, like
 * `fields`), so a formula identifier never resolves ambiguously.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE calculated_fields (
                id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                activity_id    bigint       NOT NULL REFERENCES activities (id) ON DELETE CASCADE,
                name           varchar(150) NOT NULL,
                technical_name varchar(100) NOT NULL,
                expression     text         NOT NULL,
                parsed_ast     jsonb        NOT NULL,
                output_type    output_type  NOT NULL DEFAULT 'number',
                created_at     timestamptz  NULL,
                updated_at     timestamptz  NULL,
                UNIQUE (activity_id, technical_name)
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS calculated_fields');
    }
};
