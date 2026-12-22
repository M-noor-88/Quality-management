<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Central `domains` table — ERD §4.2. Routes a subdomain to its tenant; CASCADE on tenant delete.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE domains (
                id         bigint       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                domain     varchar(255) NOT NULL UNIQUE,
                tenant_id  uuid         NOT NULL REFERENCES tenants (id) ON DELETE CASCADE,
                created_at timestamptz  NULL,
                updated_at timestamptz  NULL
            )
        SQL);

        DB::statement('CREATE INDEX domains_tenant_id_index ON domains (tenant_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS domains');
    }
};
