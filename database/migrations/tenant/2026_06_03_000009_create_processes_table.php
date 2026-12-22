<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Processes — the intersection of a management system (compliance dimension) and a
 * department (organizational dimension), D8. Both FKs are mandatory and CASCADE: deleting
 * either the standard or the department removes the processes underneath it (ERD §7).
 * `code` is unique per management system.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE processes (
                id                   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                management_system_id bigint       NOT NULL REFERENCES management_systems (id) ON DELETE CASCADE,
                department_id        bigint       NOT NULL REFERENCES departments (id) ON DELETE CASCADE,
                name                 varchar(150) NOT NULL,
                code                 varchar(30)  NOT NULL,
                sort_order           int          NOT NULL DEFAULT 0,
                created_at           timestamptz  NULL,
                updated_at           timestamptz  NULL,
                UNIQUE (management_system_id, code)
            )
        SQL);

        DB::statement('CREATE INDEX processes_ms_dept_index ON processes (management_system_id, department_id)');
        DB::statement('CREATE INDEX processes_department_id_index ON processes (department_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS processes');
    }
};
