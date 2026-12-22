<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Analytics\Models\DashboardWidget;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Services\DashboardLayoutManager;
use App\Modules\Analytics\Services\DashboardResolver;
use Tests\Support\AnalyticsBuilder;

/*
| AC-5 — dashboards and their placements are confined to a tenant's schema. Two tenants each build a
| company dashboard with a placed widget; neither schema sees the other's. Isolation is structural
| (the tenant search_path), not id-based.
*/

// Build a company dashboard with one placed widget, in the current tenant.
function dashboardIsoBuild(int $userId, string $widgetName): void
{
    $a = AnalyticsBuilder::numericActivity();
    $widget = AnalyticsBuilder::widget([
        'name' => $widgetName, 'chart_type' => ChartType::Kpi,
        'source_field_id' => $a['closed']->id, 'created_by' => $userId,
    ]);
    $dashboard = app(DashboardResolver::class)->resolve(ScopeType::Company, null);
    app(DashboardLayoutManager::class)->addWidget($dashboard, $widget);
}

it('isolates dashboards and placements between tenants', function () {
    $acmeUserId = $this->makeUser('admin', email: 'admin@acme.test')->id;
    $this->tenant->run(fn () => dashboardIsoBuild($acmeUserId, 'Acme KPI'));

    $other = $this->provision('Other Co', 'other');
    expect($other->run(fn (): int => Dashboard::query()->count()))->toBe(0);

    $otherUserId = $other->run(fn (): int => app(CreateUserAction::class)->execute(
        'Other Admin', 'admin@other.test', 'password',
        (int) Role::query()->where('slug', 'admin')->value('id'), [],
    )->id);
    $other->run(fn () => dashboardIsoBuild($otherUserId, 'Other KPI'));

    // Each schema sees exactly its own dashboard + placement; neither sees the other's widget.
    expect($this->tenant->run(fn (): int => Dashboard::query()->count()))->toBe(1);
    expect($this->tenant->run(fn (): int => DashboardWidget::query()->count()))->toBe(1);
    expect($this->tenant->run(fn (): int => Widget::query()->where('name', 'Other KPI')->count()))->toBe(0);

    expect($other->run(fn (): int => Dashboard::query()->count()))->toBe(1);
    expect($other->run(fn (): int => DashboardWidget::query()->count()))->toBe(1);
    expect($other->run(fn (): int => Widget::query()->where('name', 'Acme KPI')->count()))->toBe(0);
});
