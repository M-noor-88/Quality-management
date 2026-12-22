<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Activities — the leaves of the structure tree (ERD §5.B). Belong to one process and
 * CASCADE with it. `status` (native `activity_status`) lets an activity be closed without
 * deleting its definition; `code` is unique per process.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE activities (
                id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                process_id bigint          NOT NULL REFERENCES processes (id) ON DELETE CASCADE,
                name       varchar(150)    NOT NULL,
                code       varchar(30)     NOT NULL,
                status     activity_status NOT NULL DEFAULT 'open',
                sort_order int             NOT NULL DEFAULT 0,
                created_at timestamptz     NULL,
                updated_at timestamptz     NULL,
                UNIQUE (process_id, code)
            )
        SQL);

        DB::statement('CREATE INDEX activities_process_sort_index ON activities (process_id, sort_order)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS activities');
    }
};
