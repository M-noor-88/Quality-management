<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Finalize the tenant audit trail as APPEND-ONLY (R14, ISO) — deferred from Sprint 3 so spatie's
 * `activitylog:clean` could still prune until the viewer landed. From Sprint 12 the trail is
 * immutable: no UPDATE/DELETE on `activity_log`, ever (so `activitylog:clean` is intentionally
 * disabled — we never schedule it).
 *
 * Enforced two ways (defense in depth), mirroring the central `platform_audit_logs`:
 *   1. a BEFORE UPDATE OR DELETE trigger that RAISEs — holds even on a superuser connection
 *      (so the guarantee is real in dev/test, where the app connects as the schema owner);
 *   2. REVOKE UPDATE, DELETE FROM PUBLIC for the non-superuser app role in production.
 *
 * Dropping a tenant uses DROP SCHEMA … CASCADE (not row DELETEs), so the trigger never blocks
 * teardown; the function lives in the tenant schema and is removed with it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION activity_log_append_only()
                RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'activity_log is append-only (R-14)';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER activity_log_no_mutate
                BEFORE UPDATE OR DELETE ON activity_log
                FOR EACH ROW EXECUTE PROCEDURE activity_log_append_only();
        SQL);

        DB::statement('REVOKE UPDATE, DELETE ON activity_log FROM PUBLIC');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS activity_log_no_mutate ON activity_log');
        DB::statement('DROP FUNCTION IF EXISTS activity_log_append_only()');
    }
};
