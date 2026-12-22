<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Central `platform_users` — QMS consulting staff (ERD §4.3). Raw DDL for the
 * native types (citext email, native platform_role enum, timestamptz).
 *
 * `remember_token` is not in ERD §4.3 but is the standard Laravel Authenticatable
 * column for "remember me" sessions — small framework-required addition (CHANGELOG).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE platform_users (
                id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name           varchar(150)  NOT NULL,
                email          citext        NOT NULL UNIQUE,
                password       varchar(255)  NOT NULL,
                role           platform_role NOT NULL,
                is_active      boolean       NOT NULL DEFAULT true,
                remember_token varchar(100)  NULL,
                created_at     timestamptz   NULL,
                updated_at     timestamptz   NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS platform_users');
    }
};
