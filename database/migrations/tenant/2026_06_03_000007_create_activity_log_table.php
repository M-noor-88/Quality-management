<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Per-tenant audit trail (ERD §5.I) — the table for spatie/laravel-activitylog, created
 * inside each tenant schema so logs are physically isolated. The `LogsActivity` concern
 * starts writing here in Sprint 3; the viewer and append-only enforcement (REVOKE/trigger,
 * R14) are finalized in Sprint 12 (Plan §3.2) — so no trigger here yet (spatie's clean
 * command must still be able to prune).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE activity_log (
                id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                log_name     varchar(255) NULL,
                description  text         NOT NULL,
                subject_type varchar(255) NULL,
                subject_id   bigint       NULL,
                event        varchar(255) NULL,
                causer_type  varchar(255) NULL,
                causer_id    bigint       NULL,
                properties   jsonb        NULL,
                batch_uuid   uuid         NULL,
                created_at   timestamptz  NULL,
                updated_at   timestamptz  NULL
            )
        SQL);

        DB::statement('CREATE INDEX activity_log_log_name_index ON activity_log (log_name)');
        DB::statement('CREATE INDEX activity_log_subject_index ON activity_log (subject_type, subject_id)');
        DB::statement('CREATE INDEX activity_log_causer_index ON activity_log (causer_type, causer_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS activity_log');
    }
};
