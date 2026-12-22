<?php

declare(strict_types=1);

use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Models\DashboardWidget;
use App\Modules\Analytics\Services\DashboardResolver;
use Tests\Support\AnalyticsBuilder;

/*
| The drag-and-drop dashboard builder (Sprint 10): add (auto-placed, never duplicated), remove, and
| a debounced batch layout save of {x,y,w,h}. Composing is admin/manager only (R-4, server-side);
| viewers are read-only. Add/remove redirect back; the layout save is an XHR returning JSON.
*/

// Resolve the company dashboard + a KPI widget in the acme schema. Returns [dashboardId, widgetId].
function dashboardWithWidget(int $userId): array
{
    $a = AnalyticsBuilder::numericActivity();
    $widget = AnalyticsBuilder::widget([
        'name' => 'Closed KPI', 'chart_type' => ChartType::Kpi,
        'source_field_id' => $a['closed']->id, 'created_by' => $userId,
    ]);
    $dashboard = app(DashboardResolver::class)->resolve(ScopeType::Company, null);

    return [$dashboard->id, $widget->id];
}

it('adds a widget and auto-places it at the top', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$dashboardId, $widgetId] = $this->tenant->run(fn (): array => dashboardWithWidget($admin->id));

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId])
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->tenant->run(function () use ($dashboardId, $widgetId): void {
        $placement = DashboardWidget::query()->where('dashboard_id', $dashboardId)->firstOrFail();
        expect($placement->widget_id)->toBe($widgetId);
        expect($placement->position)->toEqual(['x' => 0, 'y' => 0, 'w' => 6, 'h' => 4]);
    });
});

it('prevents adding the same widget twice', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$dashboardId, $widgetId] = $this->tenant->run(fn (): array => dashboardWithWidget($admin->id));

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId])
        ->assertSessionHasNoErrors();
    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId])
        ->assertSessionHasErrors('widget_id');

    expect($this->tenant->run(fn (): int => DashboardWidget::query()
        ->where('dashboard_id', $dashboardId)->count()))->toBe(1);
});

it('stacks a second widget below the first', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$dashboardId, $first, $second] = $this->tenant->run(function () use ($admin): array {
        $a = AnalyticsBuilder::numericActivity();
        $w1 = AnalyticsBuilder::widget(['name' => 'A', 'chart_type' => ChartType::Kpi, 'source_field_id' => $a['closed']->id, 'created_by' => $admin->id]);
        $w2 = AnalyticsBuilder::widget(['name' => 'B', 'chart_type' => ChartType::Kpi, 'source_field_id' => $a['total']->id, 'created_by' => $admin->id]);
        $dashboard = app(DashboardResolver::class)->resolve(ScopeType::Company, null);

        return [$dashboard->id, $w1->id, $w2->id];
    });

    foreach ([$first, $second] as $widgetId) {
        $this->actingAsTenant($admin)
            ->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId])
            ->assertSessionHasNoErrors();
    }

    $this->tenant->run(function () use ($dashboardId, $second): void {
        $placement = DashboardWidget::query()->where('dashboard_id', $dashboardId)->where('widget_id', $second)->firstOrFail();
        expect($placement->position['y'])->toBe(4); // stacked below the first (height 4)
    });
});

it('saves a batch layout round-trip', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$dashboardId, $widgetId] = $this->tenant->run(fn (): array => dashboardWithWidget($admin->id));
    $this->actingAsTenant($admin)->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId]);

    $this->actingAsTenant($admin)
        ->putJson("http://acme.localhost/dashboards/{$dashboardId}/layout", [
            'layout' => [['widget_id' => $widgetId, 'x' => 2, 'y' => 3, 'w' => 4, 'h' => 5]],
        ])
        ->assertOk()->assertJson(['ok' => true]);

    $this->tenant->run(function () use ($dashboardId, $widgetId): void {
        $placement = DashboardWidget::query()->where('dashboard_id', $dashboardId)->where('widget_id', $widgetId)->firstOrFail();
        expect($placement->position)->toEqual(['x' => 2, 'y' => 3, 'w' => 4, 'h' => 5]);
    });
});

it('ignores layout entries for widgets not on the dashboard', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$dashboardId, $widgetId] = $this->tenant->run(fn (): array => dashboardWithWidget($admin->id));

    // The widget is never added; a stale client layout must not write a foreign placement row.
    $this->actingAsTenant($admin)
        ->putJson("http://acme.localhost/dashboards/{$dashboardId}/layout", [
            'layout' => [['widget_id' => $widgetId, 'x' => 1, 'y' => 1, 'w' => 3, 'h' => 3]],
        ])
        ->assertOk();

    expect($this->tenant->run(fn (): int => DashboardWidget::query()
        ->where('dashboard_id', $dashboardId)->count()))->toBe(0);
});

it('removes a widget', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$dashboardId, $widgetId] = $this->tenant->run(fn (): array => dashboardWithWidget($admin->id));
    $this->actingAsTenant($admin)->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId]);

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/dashboards/{$dashboardId}/widgets/{$widgetId}")
        ->assertSessionHasNoErrors();

    expect($this->tenant->run(fn (): int => DashboardWidget::query()
        ->where('dashboard_id', $dashboardId)->count()))->toBe(0);
});

it('lets a manager compose a dashboard', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $manager = $this->makeUser('manager', email: 'manager@acme.test');
    [$dashboardId, $widgetId] = $this->tenant->run(fn (): array => dashboardWithWidget($admin->id));

    $this->actingAsTenant($manager)
        ->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId])
        ->assertSessionHasNoErrors();

    expect($this->tenant->run(fn (): int => DashboardWidget::query()
        ->where('dashboard_id', $dashboardId)->count()))->toBe(1);
});

it('forbids a viewer from composing a dashboard', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');
    [$dashboardId, $widgetId] = $this->tenant->run(fn (): array => dashboardWithWidget($admin->id));

    $this->actingAsTenant($viewer)
        ->post("http://acme.localhost/dashboards/{$dashboardId}/widgets", ['widget_id' => $widgetId])
        ->assertForbidden();

    $this->actingAsTenant($viewer)
        ->putJson("http://acme.localhost/dashboards/{$dashboardId}/layout", ['layout' => []])
        ->assertForbidden();

    expect($this->tenant->run(fn (): int => DashboardWidget::query()
        ->where('dashboard_id', $dashboardId)->count()))->toBe(0);
});
