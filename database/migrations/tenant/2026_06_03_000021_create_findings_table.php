<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Findings — non-conformities raised against a management system (ERD §5.F). The violated standard
 * (`management_system_id`, D8), the owning `department_id`, the `owner_id` and `raised_by` are all
 * RESTRICT (work attribution is preserved — users are suspended, not deleted). `closed_by` is the
 * single approver (D4) and SET NULL. `due_date` is the SLA deadline (derived from severity at
 * creation); "overdue" is computed, never stored. Partial indexes serve the open + overdue queries.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE findings (
                id                   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                activity_record_id   bigint          NULL REFERENCES activity_records (id) ON DELETE SET NULL,
                title                varchar(200)     NOT NULL,
                severity             finding_severity NOT NULL,
                management_system_id bigint           NOT NULL REFERENCES management_systems (id) ON DELETE RESTRICT,
                department_id        bigint           NOT NULL REFERENCES departments (id) ON DELETE RESTRICT,
                owner_id             bigint           NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                clause_ref           varchar(50)      NULL,
                description          text             NULL,
                status               finding_status   NOT NULL DEFAULT 'open',
                due_date             date             NULL,
                raised_by            bigint           NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                closed_by            bigint           NULL REFERENCES users (id) ON DELETE SET NULL,
                closed_at            timestamptz      NULL,
                created_at           timestamptz      NULL,
                updated_at           timestamptz      NULL
            )
        SQL);

        DB::statement('CREATE INDEX findings_department_status_index ON findings (department_id, status)');
        DB::statement("CREATE INDEX findings_open_index ON findings (department_id, due_date) WHERE status <> 'closed'");
        DB::statement("CREATE INDEX findings_overdue_index ON findings (due_date) WHERE status <> 'closed'");
        DB::statement('CREATE INDEX findings_management_system_index ON findings (management_system_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS findings');
    }
};
