<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dynamic field definitions per activity (ERD §5.C). `technical_name` is the stable
 * identifier used by formulas — unique within an activity (DB) and across
 * fields + calculated_fields (app level). The 4 toggles, the whitelisted `validation_rules`
 * JSONB, and `has_values` (which locks the type once data exists — R19) all live here.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE fields (
                id                bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                activity_id       bigint       NOT NULL REFERENCES activities (id) ON DELETE CASCADE,
                name              varchar(150) NOT NULL,
                technical_name    varchar(100) NOT NULL,
                type              field_type   NOT NULL,
                is_required       boolean      NOT NULL DEFAULT false,
                requires_evidence boolean      NOT NULL DEFAULT false,
                show_in_dashboard boolean      NOT NULL DEFAULT false,
                show_in_report    boolean      NOT NULL DEFAULT false,
                validation_rules  jsonb        NOT NULL DEFAULT '{}',
                default_value     jsonb        NULL,
                has_values        boolean      NOT NULL DEFAULT false,
                sort_order        int          NOT NULL DEFAULT 0,
                created_at        timestamptz  NULL,
                updated_at        timestamptz  NULL,
                UNIQUE (activity_id, technical_name)
            )
        SQL);

        DB::statement('CREATE INDEX fields_activity_sort_index ON fields (activity_id, sort_order)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS fields');
    }
};
