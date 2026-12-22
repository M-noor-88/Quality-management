<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Management systems / standards (ERD §5.B, D8 — IMS). One tenant may run several
 * (ISO 9001 + ISO 27001 …); `standard_code` is unique within the schema. `status` uses the
 * native `ms_status` enum so a retired standard can be archived rather than deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE management_systems (
                id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name          varchar(150) NOT NULL,
                standard_code varchar(50)  NOT NULL UNIQUE,
                description   text         NULL,
                status        ms_status    NOT NULL DEFAULT 'active',
                sort_order    int          NOT NULL DEFAULT 0,
                created_at    timestamptz  NULL,
                updated_at    timestamptz  NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS management_systems');
    }
};
