<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use Tests\Support\AnalyticsBuilder;

/*
| The unified DashboardFilter recomputes every widget: department_id / management_system_id on the
| chart-data endpoint restrict data to sources whose activity falls in that scope. A widget whose
| activity is outside the selected scope returns empty. (Cached per filter set, so each varies.)
*/

// A KPI widget over one recorded field. Returns [widgetId, deptIn, deptOut, msIn, msOut].
function filterScenario(int $userId): array
{
    $a = AnalyticsBuilder::numericActivity(); // dept QA, management system ISO 9001
    AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 5]);
    $widget = AnalyticsBuilder::widget([
        'name' => 'Closed KPI', 'chart_type' => ChartType::Kpi,
        'source_field_id' => $a['closed']->id, 'created_by' => $userId,
    ]);

    $process = $a['activity']->process()->firstOrFail();
    $deptOut = app(CreateDepartmentAction::class)->execute(['name' => 'Safety', 'code' => 'SF'])->id;
    $msOut = app(CreateManagementSystemAction::class)->execute(['name' => 'ISO 27001', 'standard_code' => 'ISO 27001'])->id;

    return [$widget->id, $process->department_id, $deptOut, $process->management_system_id, $msOut];
}

it('filters widget data by department', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$widgetId, $deptIn, $deptOut] = $this->tenant->run(fn (): array => filterScenario($admin->id));
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');

    $url = "http://acme.localhost/analytics/widgets/{$widgetId}/data";

    expect($this->actingAsTenant($viewer)->getJson($url)->json('tiles.0.value'))->toEqual(5);
    expect($this->actingAsTenant($viewer)->getJson("{$url}?department_id={$deptIn}")->json('tiles.0.value'))->toEqual(5);
    expect($this->actingAsTenant($viewer)->getJson("{$url}?department_id={$deptOut}")->json('tiles.0.value'))->toBeNull();
});

it('filters widget data by management system', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$widgetId, , , $msIn, $msOut] = $this->tenant->run(fn (): array => filterScenario($admin->id));
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');

    $url = "http://acme.localhost/analytics/widgets/{$widgetId}/data";

    expect($this->actingAsTenant($viewer)->getJson("{$url}?management_system_id={$msIn}")->json('tiles.0.value'))->toEqual(5);
    expect($this->actingAsTenant($viewer)->getJson("{$url}?management_system_id={$msOut}")->json('tiles.0.value'))->toBeNull();
});
