<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Central `platform_audit_logs` — append-only trail of platform-staff actions (ERD §4.6):
 * tenant dashboard visits (R3.1) and activate/suspend/archive/reset (R28). `inet` IP type.
 *
 * Append-only is enforced two ways (defense in depth):
 *   1. a BEFORE UPDATE OR DELETE trigger that RAISEs — works even for a superuser
 *      connection (REVOKE alone does not), so the guarantee holds in dev and prod;
 *   2. REVOKE UPDATE, DELETE FROM PUBLIC for the non-superuser app role in production.
 *
 * Note: the FK ON DELETE SET NULL means hard-deleting a referenced tenant/platform_user
 * would attempt an UPDATE here and the trigger would block it — intentional: the console
 * archives (never hard-deletes) tenants, so the trail is immutable. Tests TRUNCATE to reset
 * (TRUNCATE does not fire row-level triggers).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE platform_audit_logs (
                id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                platform_user_id bigint       NULL REFERENCES platform_users (id) ON DELETE SET NULL,
                tenant_id        uuid         NULL REFERENCES tenants (id)        ON DELETE SET NULL,
                action           varchar(100) NOT NULL,
                properties       jsonb        NULL,
                ip_address       inet         NULL,
                created_at       timestamptz  NOT NULL DEFAULT now()
            )
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION platform_audit_logs_append_only()
                RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'platform_audit_logs is append-only (R-3)';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER platform_audit_logs_no_mutate
                BEFORE UPDATE OR DELETE ON platform_audit_logs
                FOR EACH ROW EXECUTE PROCEDURE platform_audit_logs_append_only();
        SQL);

        DB::statement('REVOKE UPDATE, DELETE ON platform_audit_logs FROM PUBLIC');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS platform_audit_logs_no_mutate ON platform_audit_logs');
        DB::statement('DROP FUNCTION IF EXISTS platform_audit_logs_append_only()');
        DB::statement('DROP TABLE IF EXISTS platform_audit_logs');
    }
};
