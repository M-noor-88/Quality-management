<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Finding comments (Sprint 17, ERD §5.F) — a threaded discussion on a finding between the org's
 * own users and an assigned consultant. CASCADEs with its finding. `author_kind` says whether the
 * author is an org user (tenant `users.id`) or a consultant (central `platform_users.id`); because
 * a consultant lives in a different schema, `author_id` carries NO foreign key and `author_name`
 * is cached for display — the same no-cross-schema-FK reality as the central rollups (R7 risk).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE finding_comments (
                id          bigint              GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                finding_id  bigint              NOT NULL REFERENCES findings (id) ON DELETE CASCADE,
                author_kind comment_author_kind NOT NULL,
                author_id   bigint              NOT NULL,
                author_name varchar(150)        NOT NULL,
                body        text                NOT NULL,
                created_at  timestamptz         NULL,
                updated_at  timestamptz         NULL
            )
        SQL);

        DB::statement('CREATE INDEX finding_comments_finding_index ON finding_comments (finding_id, id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS finding_comments');
    }
};
