<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Evidence files — uploaded documents on the local `evidence` disk (ERD §5.G). `storage_path`
 * is the relative on-disk path (`tenants/{tenant}/evidence/…`), never a public URL — files are
 * served only through a temporary signed route. Exactly-one-owner is enforced by the
 * `num_nonnulls(...) <= 1` CHECK (0 owners = an orphaned/archived file is allowed).
 *
 * R13 (archive-not-delete): when an owner is removed the FK is SET NULL and `archived_at` is
 * stamped — the row and the on-disk file persist. The `finding_id` / `corrective_action_id`
 * columns exist now (so the CHECK is final), but their FK constraints are added in Sprint 11
 * once those tables exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE evidence_files (
                id                   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                storage_path         varchar(500) NOT NULL UNIQUE,
                original_name        varchar(255) NOT NULL,
                mime_type            varchar(100) NOT NULL,
                size_bytes           bigint       NOT NULL,
                uploaded_by          bigint       NOT NULL REFERENCES users (id),
                field_value_id       bigint       NULL REFERENCES field_values (id) ON DELETE SET NULL,
                activity_record_id   bigint       NULL REFERENCES activity_records (id) ON DELETE SET NULL,
                finding_id           bigint       NULL,
                corrective_action_id bigint       NULL,
                archived_at          timestamptz  NULL,
                created_at           timestamptz  NOT NULL,
                CHECK (num_nonnulls(field_value_id, activity_record_id, finding_id, corrective_action_id) <= 1)
            )
        SQL);

        DB::statement('CREATE INDEX evidence_files_field_value_index ON evidence_files (field_value_id) WHERE archived_at IS NULL');
        DB::statement('CREATE INDEX evidence_files_activity_record_index ON evidence_files (activity_record_id) WHERE archived_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS evidence_files');
    }
};
