<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Activity records — the header of one form filling (ERD §5.C). A record is one submission of
 * an activity for a reference `period_date`; several records may share a period (e.g. multiple
 * audits in a month). `created_by` is RESTRICT (work attribution is preserved — users are
 * suspended, never hard-deleted); `updated_by` SET NULL keeps the row when an editor leaves.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE activity_records (
                id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                activity_id bigint        NOT NULL REFERENCES activities (id) ON DELETE CASCADE,
                period_date date          NOT NULL,
                status      record_status NOT NULL DEFAULT 'submitted',
                created_by  bigint        NOT NULL REFERENCES users (id),
                updated_by  bigint        NULL     REFERENCES users (id) ON DELETE SET NULL,
                created_at  timestamptz   NULL,
                updated_at  timestamptz   NULL
            )
        SQL);

        DB::statement('CREATE INDEX activity_records_activity_period_index ON activity_records (activity_id, period_date)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS activity_records');
    }
};
