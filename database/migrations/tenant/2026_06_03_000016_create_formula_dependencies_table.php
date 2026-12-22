<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Formula dependencies — the edges of the dependency graph (ERD §5.D). Each row says a
 * calculated field depends on exactly one input: either a `field` OR another
 * `calculated_field` (the `num_nonnulls(...) = 1` CHECK enforces "exactly one owner", R-3).
 * The reverse indexes on both `depends_on_*` FKs power reverse invalidation (when an input
 * changes, find the formulas that depend on it) and cycle detection.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE formula_dependencies (
                id                             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                calculated_field_id            bigint      NOT NULL REFERENCES calculated_fields (id) ON DELETE CASCADE,
                depends_on_field_id            bigint      NULL REFERENCES fields (id) ON DELETE CASCADE,
                depends_on_calculated_field_id bigint      NULL REFERENCES calculated_fields (id) ON DELETE CASCADE,
                created_at                     timestamptz NULL,
                CHECK (num_nonnulls(depends_on_field_id, depends_on_calculated_field_id) = 1)
            )
        SQL);

        DB::statement('CREATE INDEX formula_dependencies_owner_index ON formula_dependencies (calculated_field_id)');
        DB::statement('CREATE INDEX formula_dependencies_field_index ON formula_dependencies (depends_on_field_id)');
        DB::statement('CREATE INDEX formula_dependencies_calc_index ON formula_dependencies (depends_on_calculated_field_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS formula_dependencies');
    }
};
