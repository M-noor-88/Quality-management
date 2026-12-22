<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Consultation notes (Sprint 17, ERD §5.F) — org-level recommendations a consultant leaves for the
 * client, reviewed and acknowledged by an Org Admin/Manager. Optionally scoped to one management
 * system (SET NULL if that standard is later archived/removed). The author is a central consultant
 * (no cross-schema FK — `author_name` cached); `acknowledged_by` is a tenant user (SET NULL).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE consultation_notes (
                id                   bigint       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                management_system_id bigint       NULL REFERENCES management_systems (id) ON DELETE SET NULL,
                title                varchar(200) NOT NULL,
                body                 text         NOT NULL,
                author_id            bigint       NOT NULL,
                author_name          varchar(150) NOT NULL,
                status               note_status  NOT NULL DEFAULT 'open',
                acknowledged_by      bigint       NULL REFERENCES users (id) ON DELETE SET NULL,
                acknowledged_at      timestamptz  NULL,
                created_at           timestamptz  NULL,
                updated_at           timestamptz  NULL
            )
        SQL);

        DB::statement('CREATE INDEX consultation_notes_status_index ON consultation_notes (status)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS consultation_notes');
    }
};
