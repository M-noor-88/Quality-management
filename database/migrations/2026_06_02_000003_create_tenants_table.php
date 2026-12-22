<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Central `tenants` table — ERD §4.1. Raw DDL so the native types land exactly:
 * uuid PK with gen_random_uuid(), citext slug, native tenant_status enum, timestamptz.
 *
 * `data jsonb` is NOT in the ERD: stancl/tenancy stores internal virtual keys there
 * (VirtualColumn). Nullable and framework-required — recorded as a deviation (CHANGELOG / ERD note).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE tenants (
                id               uuid         PRIMARY KEY DEFAULT gen_random_uuid(),
                name             varchar(200) NOT NULL,
                slug             citext       NOT NULL UNIQUE,
                schema_name      varchar(63)  NOT NULL UNIQUE,
                primary_standard varchar(100) NULL,
                status           tenant_status NOT NULL DEFAULT 'active',
                suspended_reason text         NULL,
                suspended_at     timestamptz  NULL,
                data             jsonb        NULL,
                created_at       timestamptz  NULL,
                updated_at       timestamptz  NULL
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS tenants');
    }
};
