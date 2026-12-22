<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Org departments (ERD §5.A). `manager_id` is SET NULL — losing a manager must not break
 * the department. `code` is unique within the tenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE departments (
                id                 bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name               varchar(150) NOT NULL,
                code               varchar(20)  NOT NULL UNIQUE,
                manager_id         bigint       NULL REFERENCES users (id) ON DELETE SET NULL,
                planned_user_count int          NOT NULL DEFAULT 0,
                sort_order         int          NOT NULL DEFAULT 0,
                created_at         timestamptz  NULL,
                updated_at         timestamptz  NULL
            )
        SQL);

        DB::statement('CREATE INDEX departments_manager_id_index ON departments (manager_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS departments');
    }
};
