<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Central `leads` — enquiries from the public marketing site's "Contact us" form. A prospective
 * client leaves their details and a message; the QMS super admin sees them in the Console inbox and
 * marks each handled once followed up. Lives on the **central** connection (it's a platform-level
 * concern, not a tenant's data). Email stays in-app only (R-9) — no auto-reply is sent; the inbox is
 * the queue. `handled_at`/`handled_by` record follow-up; the partial index keeps the "new" list fast.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE leads (
                id         bigint       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name       varchar(150) NOT NULL,
                email      varchar(255) NOT NULL,
                company    varchar(150) NULL,
                message    text         NOT NULL,
                handled_at timestamptz  NULL,
                handled_by bigint       NULL REFERENCES platform_users(id) ON DELETE SET NULL,
                created_at timestamptz  NULL,
                updated_at timestamptz  NULL
            )
        SQL);

        DB::statement('CREATE INDEX idx_leads_new ON leads (created_at) WHERE handled_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS leads');
    }
};
