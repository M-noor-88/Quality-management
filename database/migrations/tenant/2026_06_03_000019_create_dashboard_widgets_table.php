<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard ↔ widget placements (ERD §5.E). A widget is defined once and placed on N dashboards,
 * each placement carrying its own `position` ({x,y,w,h} for react-grid-layout). UNIQUE(dashboard_id,
 * widget_id) keeps a widget from being placed twice on the same dashboard. The table exists now so
 * the schema is complete; the drag-and-drop canvas that writes `position` is Sprint 10 (R-9).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE dashboard_widgets (
                id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                dashboard_id bigint      NOT NULL REFERENCES dashboards (id) ON DELETE CASCADE,
                widget_id    bigint      NOT NULL REFERENCES widgets (id) ON DELETE CASCADE,
                position     jsonb       NOT NULL,
                sort_order   int         NOT NULL DEFAULT 0,
                created_at   timestamptz NULL,
                updated_at   timestamptz NULL,
                UNIQUE (dashboard_id, widget_id)
            )
        SQL);

        DB::statement('CREATE INDEX dashboard_widgets_dashboard_index ON dashboard_widgets (dashboard_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS dashboard_widgets');
    }
};
