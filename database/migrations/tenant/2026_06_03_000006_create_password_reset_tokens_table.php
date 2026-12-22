<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Per-tenant password reset tokens (ERD §2 framework note). Each schema has its own table
 * so the tenant password broker (`users`) is fully isolated from the central one. `email`
 * is `public.citext` (the type lives in public).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE password_reset_tokens (
                email      public.citext PRIMARY KEY,
                token      varchar(255)  NOT NULL,
                created_at timestamptz   NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS password_reset_tokens');
    }
};
