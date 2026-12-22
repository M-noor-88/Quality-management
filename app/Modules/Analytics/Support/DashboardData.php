<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Support;

use App\Modules\Access\Models\Department;
use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Analytics\Models\DashboardWidget;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Structure\Models\ManagementSystem;

/**
 * Serializes a dashboard + its placements into the camelCased shape the DashboardCanvas consumes:
 * each placed widget as a full WidgetNode (so tiles render live), their {x,y,w,h} positions, and
 * the palette of not-yet-placed widgets. Plus the DashboardFilter options and the scope switcher.
 * Presentation only (mirrors WidgetData).
 */
final class DashboardData
{
    /**
     * @return array<string, mixed>
     */
    public static function forScope(Dashboard $dashboard): array
    {
        $placements = $dashboard->dashboardWidgets()
            ->with(['widget.sources.field', 'widget.sources.calculatedField'])
            ->orderBy('sort_order')
            ->get()
            ->filter(static fn (DashboardWidget $dw): bool => $dw->widget !== null)
            ->values();

        $widgets = $placements->map(static fn (DashboardWidget $dw): array => WidgetData::one($dw->widget))->all();

        $tiles = $placements->map(static fn (DashboardWidget $dw): array => [
            'widgetId' => $dw->widget_id,
            'x' => (int) ($dw->position['x'] ?? 0),
            'y' => (int) ($dw->position['y'] ?? 0),
            'w' => (int) ($dw->position['w'] ?? 6),
            'h' => (int) ($dw->position['h'] ?? 4),
        ])->all();

        $available = Widget::query()
            ->whereNotIn('id', $placements->pluck('widget_id')->all())
            ->orderBy('name')
            ->get(['id', 'name', 'chart_type'])
            ->map(static fn (Widget $w): array => [
                'id' => $w->id,
                'name' => $w->name,
                'chartType' => $w->chart_type->value,
            ])->all();

        return [
            'id' => $dashboard->id,
            'scopeType' => $dashboard->scope_type->value,
            'scopeId' => $dashboard->scope_id,
            'name' => $dashboard->name,
            'placements' => $tiles,
            'widgets' => $widgets,
            'availableWidgets' => $available,
        ];
    }

    /**
     * Department + management-system options for the DashboardFilter (the date range is client-side).
     *
     * @return array<string, mixed>
     */
    public static function filterOptions(): array
    {
        return [
            'departments' => Department::query()->orderBy('name')->get(['id', 'name'])
                ->map(static fn (Department $d): array => ['id' => $d->id, 'name' => $d->name])->all(),
            'managementSystems' => ManagementSystem::query()->orderBy('name')->get(['id', 'name', 'standard_code'])
                ->map(static fn (ManagementSystem $m): array => [
                    'id' => $m->id, 'name' => $m->name, 'standardCode' => $m->standard_code,
                ])->all(),
        ];
    }

    /**
     * The scopes a user can switch between: company + each management system + each department.
     * Activities/processes have dashboards too (reachable by URL) but are kept out of the switcher
     * to keep it scannable.
     *
     * @return list<array<string, mixed>>
     */
    public static function scopeLinks(): array
    {
        $links = [['type' => 'company', 'id' => null, 'name' => 'Company', 'href' => '/dashboards']];

        foreach (ManagementSystem::query()->orderBy('name')->get(['id', 'name']) as $ms) {
            $links[] = [
                'type' => 'management_system', 'id' => $ms->id, 'name' => $ms->name,
                'href' => "/dashboards/management_system/{$ms->id}",
            ];
        }

        foreach (Department::query()->orderBy('name')->get(['id', 'name']) as $dept) {
            $links[] = [
                'type' => 'department', 'id' => $dept->id, 'name' => $dept->name,
                'href' => "/dashboards/department/{$dept->id}",
            ];
        }

        return $links;
    }
}
