<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `tasks` (ERD §5.H) — work assignment inside a tenant schema. A task is generated when a finding
 * or a corrective action is assigned (Sprint 12); it points back at its source via the nullable
 * `finding_id` / `corrective_action_id` (SET NULL so deleting the source archives the link, not the
 * task). `assignee_id` SET NULL keeps the task if the user is removed; `created_by` RESTRICT preserves
 * attribution. The partial index serves the hot "My Pending Tasks" lookup (status <> 'done').
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE tasks (
                id                   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                title                varchar(200)  NOT NULL,
                description          text          NULL,
                assignee_id          bigint        NULL REFERENCES users (id)              ON DELETE SET NULL,
                priority             task_priority NOT NULL DEFAULT 'medium',
                status               task_status   NOT NULL DEFAULT 'pending',
                due_date             date          NULL,
                finding_id           bigint        NULL REFERENCES findings (id)           ON DELETE SET NULL,
                corrective_action_id bigint        NULL REFERENCES corrective_actions (id) ON DELETE SET NULL,
                created_by           bigint        NOT NULL REFERENCES users (id)          ON DELETE RESTRICT,
                completed_at         timestamptz   NULL,
                created_at           timestamptz   NULL,
                updated_at           timestamptz   NULL
            )
        SQL);

        // "My Pending Tasks" — the open queue for an assignee (Plan §5.12 / ERD §8.3).
        DB::statement("CREATE INDEX idx_tasks_pending ON tasks (assignee_id, status) WHERE status <> 'done'");
        // Reverse lookups for cascade/archival when a finding or CAPA is removed.
        DB::statement('CREATE INDEX tasks_finding_index ON tasks (finding_id)');
        DB::statement('CREATE INDEX tasks_corrective_action_index ON tasks (corrective_action_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS tasks');
    }
};
