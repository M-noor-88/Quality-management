<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Field values — one normalized row per (record × field), ERD §5.C. The value is the standard
 * `{ "v": <scalar> }` JSONB envelope (the CHECK guarantees the `v` key is present); for
 * number/percentage fields the scalar is also denormalized into `numeric_value` so dashboards
 * aggregate without a per-row cast (a partial index covers the non-null numerics). One value
 * per field per record (UNIQUE) — the upsert key for data entry.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE field_values (
                id                 bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                activity_record_id bigint      NOT NULL REFERENCES activity_records (id) ON DELETE CASCADE,
                field_id           bigint      NOT NULL REFERENCES fields (id) ON DELETE CASCADE,
                value              jsonb       NOT NULL,
                numeric_value      numeric     NULL,
                created_at         timestamptz NULL,
                updated_at         timestamptz NULL,
                UNIQUE (activity_record_id, field_id),
                -- The {"v": …} envelope must always carry the `v` key. Written as jsonb_exists()
                -- rather than the `?` operator so Laravel's prepared statement doesn't treat the
                -- `?` as a bind placeholder.
                CHECK (jsonb_exists(value, 'v'))
            )
        SQL);

        DB::statement('CREATE INDEX field_values_field_index ON field_values (field_id)');
        DB::statement('CREATE INDEX field_values_numeric_index ON field_values (field_id, numeric_value) WHERE numeric_value IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS field_values');
    }
};
