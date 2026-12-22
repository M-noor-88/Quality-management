<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Exceptions\WidgetAlreadyOnDashboard;
use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Analytics\Models\DashboardWidget;
use App\Modules\Analytics\Models\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manages a dashboard's widget placements (ERD §5.E): add a widget (auto-placed at the bottom,
 * never duplicated — UNIQUE(dashboard_id, widget_id)), remove one, and batch-save the grid layout.
 * Positions are {x,y,w,h} for react-grid-layout on a 12-column grid. Every write is tenant-scoped
 * (the model connection follows the tenant search_path).
 */
final class DashboardLayoutManager
{
    /** Default tile size when a widget is first placed. */
    private const DEFAULT_WIDTH = 6;

    private const DEFAULT_HEIGHT = 4;

    /**
     * Place a widget on the dashboard, stacked below the existing tiles. Re-adding an already-
     * placed widget throws (prevent duplicates) rather than tripping the UNIQUE constraint.
     */
    public function addWidget(Dashboard $dashboard, Widget $widget): DashboardWidget
    {
        $placements = $dashboard->dashboardWidgets()->get();

        if ($placements->contains('widget_id', $widget->id)) {
            throw WidgetAlreadyOnDashboard::make($widget->id);
        }

        return $dashboard->dashboardWidgets()->create([
            'widget_id' => $widget->id,
            'position' => $this->nextPosition($placements),
            'sort_order' => $placements->count(),
        ]);
    }

    /** Remove a widget from the dashboard (no-op if it isn't placed). */
    public function removeWidget(Dashboard $dashboard, Widget $widget): void
    {
        $dashboard->dashboardWidgets()->where('widget_id', $widget->id)->delete();
    }

    /**
     * Batch-save the grid layout: update each placement's {x,y,w,h} by widget_id, in one
     * transaction. Entries for widgets not on this dashboard are ignored (mirrors the Reorderable
     * safety — a stale client can't write foreign rows).
     *
     * @param  list<array{widget_id: int, x: int, y: int, w: int, h: int}>  $layout
     */
    public function saveLayout(Dashboard $dashboard, array $layout): void
    {
        $placements = $dashboard->dashboardWidgets()->get()->keyBy('widget_id');

        DB::transaction(function () use ($layout, $placements): void {
            foreach ($layout as $tile) {
                $placement = $placements->get($tile['widget_id']);
                if (! $placement instanceof DashboardWidget) {
                    continue;
                }

                $placement->update([
                    'position' => [
                        'x' => $tile['x'],
                        'y' => $tile['y'],
                        'w' => $tile['w'],
                        'h' => $tile['h'],
                    ],
                ]);
            }
        });
    }

    /**
     * Auto-place: stack the new tile below the lowest existing one, at default size, x=0.
     *
     * @param  Collection<int, DashboardWidget>  $placements
     * @return array{x: int, y: int, w: int, h: int}
     */
    private function nextPosition($placements): array
    {
        $bottom = 0;
        foreach ($placements as $placement) {
            $position = $placement->position;
            $bottom = max($bottom, (int) ($position['y'] ?? 0) + (int) ($position['h'] ?? 0));
        }

        return ['x' => 0, 'y' => $bottom, 'w' => self::DEFAULT_WIDTH, 'h' => self::DEFAULT_HEIGHT];
    }
}
