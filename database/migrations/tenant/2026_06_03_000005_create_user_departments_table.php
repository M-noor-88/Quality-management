<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * User ↔ Department scope (ERD §5.A) — the heart of RBAC together with `roles.permissions`
 * (D1). A non-admin user only sees the departments listed here. Composite PK; both sides
 * CASCADE.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE user_departments (
                user_id       bigint NOT NULL REFERENCES users (id)       ON DELETE CASCADE,
                department_id bigint NOT NULL REFERENCES departments (id) ON DELETE CASCADE,
                PRIMARY KEY (user_id, department_id)
            )
        SQL);

        DB::statement('CREATE INDEX user_departments_department_id_index ON user_departments (department_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS user_departments');
    }
};
