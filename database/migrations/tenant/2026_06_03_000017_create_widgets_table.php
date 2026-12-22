<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Widgets — a chart definition (ERD §5.E). A widget draws from ONE OR MORE sources (each a field
 * or a calculated field), held in `widget_sources`; on a line/bar each source is a series, on a
 * pie a slice, in a table a column, and a KPI shows one tile per source. `aggregation` applies to
 * every source. `time_filter` is the DEFAULT time grouping — the viewer overrides it at view time
 * (it's a runtime filter, not fixed). `config` holds presentation options. `name` is unique per
 * tenant. Audited via LogsActivity on the model.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE widgets (
                id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name        varchar(150)     NOT NULL,
                chart_type  chart_type       NOT NULL,
                aggregation aggregation_type NULL,
                time_filter time_filter      NOT NULL DEFAULT 'all_time',
                config      jsonb            NOT NULL DEFAULT '{}',
                created_by  bigint           NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                created_at  timestamptz      NULL,
                updated_at  timestamptz      NULL
            )
        SQL);

        DB::statement('CREATE UNIQUE INDEX widgets_name_unique ON widgets (name)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS widgets');
    }
};
