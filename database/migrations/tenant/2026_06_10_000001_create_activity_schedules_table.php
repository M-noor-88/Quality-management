<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Activity schedules — the recurring cadence an Admin attaches to an activity so the system reminds
 * the department before a deadline and warns them when it's overdue (Activity Scheduling feature).
 *
 * One schedule per activity (UNIQUE). `next_due_on` is the pointer to the current cycle's deadline;
 * the daily reminder job advances it as cycles are satisfied (a data-entry record for the period).
 * `reminder_lead_days` is how many days before the deadline the reminder fires. `last_reminded_for` /
 * `last_warned_for` hold the due-date we've already notified about, so the daily job never double-sends
 * (idempotency). Overdue is DERIVED (`next_due_on < today` and the cycle has no record) — never stored,
 * mirroring the findings-overdue rule. CASCADE with the activity; `created_by` RESTRICT keeps attribution.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE TYPE schedule_frequency AS ENUM ('weekly', 'monthly', 'quarterly', 'yearly')");

        DB::statement(<<<'SQL'
            CREATE TABLE activity_schedules (
                id                 bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                activity_id        bigint             NOT NULL UNIQUE REFERENCES activities (id) ON DELETE CASCADE,
                frequency          schedule_frequency NOT NULL,
                next_due_on        date               NOT NULL,
                reminder_lead_days int                NOT NULL DEFAULT 3,
                is_active          boolean            NOT NULL DEFAULT true,
                last_reminded_for  date               NULL,
                last_warned_for    date               NULL,
                created_by         bigint             NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                created_at         timestamptz        NULL,
                updated_at         timestamptz        NULL,
                CONSTRAINT reminder_lead_days_nonneg CHECK (reminder_lead_days >= 0)
            )
        SQL);

        // The daily job scans active schedules by their due date; a partial index keeps it tight.
        DB::statement('CREATE INDEX activity_schedules_due_index ON activity_schedules (next_due_on) WHERE is_active');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS activity_schedules');
        DB::statement('DROP TYPE IF EXISTS schedule_frequency');
    }
};
