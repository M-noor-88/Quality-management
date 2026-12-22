<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Wires the evidence owner FKs that were deferred from Sprint 6 (ERD §5.G / §7): now that
 * `findings` and `corrective_actions` exist, `evidence_files.finding_id` and `corrective_action_id`
 * gain their FK constraints (ON DELETE SET NULL — archive-not-delete, R13). Partial indexes serve
 * the "live evidence for this finding / CAPA" lookups. The exactly-one-owner CHECK already covers
 * these columns (created in Sprint 6).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE evidence_files
                ADD CONSTRAINT evidence_files_finding_fk
                    FOREIGN KEY (finding_id) REFERENCES findings (id) ON DELETE SET NULL,
                ADD CONSTRAINT evidence_files_corrective_action_fk
                    FOREIGN KEY (corrective_action_id) REFERENCES corrective_actions (id) ON DELETE SET NULL
        SQL);

        DB::statement('CREATE INDEX evidence_files_finding_index ON evidence_files (finding_id) WHERE archived_at IS NULL');
        DB::statement('CREATE INDEX evidence_files_corrective_action_index ON evidence_files (corrective_action_id) WHERE archived_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS evidence_files_finding_index');
        DB::statement('DROP INDEX IF EXISTS evidence_files_corrective_action_index');
        DB::statement('ALTER TABLE evidence_files DROP CONSTRAINT IF EXISTS evidence_files_finding_fk');
        DB::statement('ALTER TABLE evidence_files DROP CONSTRAINT IF EXISTS evidence_files_corrective_action_fk');
    }
};
