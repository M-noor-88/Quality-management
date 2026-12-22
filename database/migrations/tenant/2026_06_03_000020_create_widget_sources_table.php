<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Widget sources — a widget's one-or-more data inputs (ERD §5.E, extended). Each row binds the
 * widget to exactly ONE input: a `field` OR a `calculated_field` (the `num_nonnulls(...) = 1`
 * CHECK, R-3 — applied per row rather than per widget so a widget can have several). A widget
 * can't reference the same field/KPI twice (the per-widget UNIQUE indexes). The reverse indexes on
 * both source FKs power event-driven cache invalidation (find the widgets a changed input feeds).
 * Deleting a charted field/KPI removes its source rows (CASCADE).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE widget_sources (
                id                         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                widget_id                  bigint      NOT NULL REFERENCES widgets (id) ON DELETE CASCADE,
                source_field_id            bigint      NULL REFERENCES fields (id) ON DELETE CASCADE,
                source_calculated_field_id bigint      NULL REFERENCES calculated_fields (id) ON DELETE CASCADE,
                sort_order                 int         NOT NULL DEFAULT 0,
                created_at                 timestamptz NULL,
                updated_at                 timestamptz NULL,
                CHECK (num_nonnulls(source_field_id, source_calculated_field_id) = 1)
            )
        SQL);

        DB::statement('CREATE INDEX widget_sources_widget_index ON widget_sources (widget_id)');
        DB::statement('CREATE INDEX widget_sources_field_index ON widget_sources (source_field_id)');
        DB::statement('CREATE INDEX widget_sources_calc_index ON widget_sources (source_calculated_field_id)');
        DB::statement('CREATE UNIQUE INDEX widget_sources_unique_field ON widget_sources (widget_id, source_field_id) WHERE source_field_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX widget_sources_unique_calc ON widget_sources (widget_id, source_calculated_field_id) WHERE source_calculated_field_id IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS widget_sources');
    }
};
