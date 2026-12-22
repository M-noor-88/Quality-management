<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The 5 fixed roles per tenant (ERD §5.A / §11). `slug` is the native `role_slug` enum
 * (created in the tenant schema by the enums migration). `permissions` holds the
 * 9-permission array; rows are seeded at onboarding by SeedTenantRolesAction.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE roles (
                id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                slug        role_slug    NOT NULL UNIQUE,
                name        varchar(100) NOT NULL,
                permissions jsonb        NOT NULL DEFAULT '[]',
                created_at  timestamptz  NULL,
                updated_at  timestamptz  NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS roles');
    }
};
