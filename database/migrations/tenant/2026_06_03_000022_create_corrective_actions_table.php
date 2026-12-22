<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrective actions (CAPA) — the fix for a finding (ERD §5.F). CASCADEs with its finding. The
 * `owner_id` is RESTRICT (attribution), `verified_by` is the single approver (D4) and SET NULL.
 * `implemented_at` / `verified_at` mark the lifecycle; a CAPA is never closed without evidence (R17,
 * enforced in the Approve & Close action).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE corrective_actions (
                id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                finding_id     bigint        NOT NULL REFERENCES findings (id) ON DELETE CASCADE,
                root_cause     text          NULL,
                action_plan    text          NULL,
                owner_id       bigint        NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                target_date    date          NULL,
                implemented_at timestamptz   NULL,
                status         action_status NOT NULL DEFAULT 'open',
                verified_by    bigint        NULL REFERENCES users (id) ON DELETE SET NULL,
                verified_at    timestamptz   NULL,
                created_at     timestamptz   NULL,
                updated_at     timestamptz   NULL
            )
        SQL);

        DB::statement('CREATE INDEX corrective_actions_finding_index ON corrective_actions (finding_id)');
        DB::statement('CREATE INDEX corrective_actions_status_index ON corrective_actions (status)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS corrective_actions');
    }
};
