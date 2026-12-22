<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The org's employees (ERD §5.A). `email` is `public.citext` — the citext type lives in
 * the public schema (the tenant search_path is scoped to the tenant schema only, Sprint 1
 * deviation), so it must be schema-qualified. `role_id` is RESTRICT: a role in use can't
 * be deleted (the 5 roles are seeded anyway).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE users (
                id                bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name              varchar(150)  NOT NULL,
                email             public.citext NOT NULL UNIQUE,
                password          varchar(255)  NOT NULL,
                role_id           bigint        NOT NULL REFERENCES roles (id) ON DELETE RESTRICT,
                status            user_status   NOT NULL DEFAULT 'active',
                email_verified_at timestamptz   NULL,
                remember_token    varchar(100)  NULL,
                created_at        timestamptz   NULL,
                updated_at        timestamptz   NULL
            )
        SQL);

        DB::statement('CREATE INDEX users_role_id_index ON users (role_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS users');
    }
};
