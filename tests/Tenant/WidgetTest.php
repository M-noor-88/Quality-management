<?php

declare(strict_types=1);

use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use Tests\Support\AnalyticsBuilder;

/*
| Widget CRUD over HTTP: admin-only management, the exactly-one-source rule (R-3), per-tenant name
| uniqueness, and the view_dashboard-gated chart-data endpoint.
*/

// Build an activity with a numeric field + a calc field; returns [fieldId, calcId, activityId, fieldId].
function widgetSources(): array
{
    $a = AnalyticsBuilder::numericActivity();
    $calc = app(CreateCalculatedFieldAction::class)->execute($a['activity'], [
        'name' => 'Closure Rate', 'expression' => '(closed/total)*100',
    ]);

    return [$a['closed']->id, $calc->id, $a['activity']->id, $a['closed']->id];
}

it('lets an admin create a field-sourced widget', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$fieldId] = $this->tenant->run(fn (): array => widgetSources());

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/analytics/widgets', [
            'name' => 'Closed per month',
            'chart_type' => 'bar',
            'sources' => [['source_field_id' => $fieldId]],
            'aggregation' => 'sum',
            'time_filter' => 'monthly',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->tenant->run(function () use ($fieldId): void {
        $widget = Widget::query()->where('name', 'Closed per month')->firstOrFail();
        expect($widget->chart_type)->toBe(ChartType::Bar);
        expect($widget->sources)->toHaveCount(1);
        expect($widget->sources->first()->source_field_id)->toBe($fieldId);
    });
});

it('lets an admin create a multi-source widget', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$fieldId, $calcId] = $this->tenant->run(fn (): array => widgetSources());

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/analytics/widgets', [
            'name' => 'Closed vs rate',
            'chart_type' => 'line',
            'sources' => [
                ['source_field_id' => $fieldId],
                ['source_calculated_field_id' => $calcId],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->tenant->run(function (): void {
        $widget = Widget::query()->where('name', 'Closed vs rate')->firstOrFail();
        expect($widget->sources)->toHaveCount(2);
    });
});

it('rejects a widget with no source', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn (): array => widgetSources());

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/analytics/widgets', ['name' => 'Sourceless', 'chart_type' => 'kpi'])
        ->assertSessionHasErrors('sources');

    expect($this->tenant->run(fn (): int => Widget::query()->count()))->toBe(0);
});

it('rejects a source that binds two inputs', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$fieldId, $calcId] = $this->tenant->run(fn (): array => widgetSources());

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/analytics/widgets', [
            'name' => 'Bad source',
            'chart_type' => 'kpi',
            'sources' => [['source_field_id' => $fieldId, 'source_calculated_field_id' => $calcId]],
        ])
        ->assertSessionHasErrors('sources.0');

    expect($this->tenant->run(fn (): int => Widget::query()->count()))->toBe(0);
});

it('enforces a unique widget name per tenant', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$fieldId] = $this->tenant->run(function () use ($admin): array {
        $sources = widgetSources();
        AnalyticsBuilder::widget(['name' => 'Duplicate', 'source_field_id' => $sources[0], 'created_by' => $admin->id]);

        return $sources;
    });

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/analytics/widgets', [
            'name' => 'Duplicate', 'chart_type' => 'kpi', 'sources' => [['source_field_id' => $fieldId]],
        ])
        ->assertSessionHasErrors('name');
});

it('forbids a non-admin from managing widgets', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$fieldId] = $this->tenant->run(fn (): array => widgetSources());
    $manager = $this->makeUser('manager', email: 'manager@acme.test');

    $this->actingAsTenant($manager)
        ->post('http://acme.localhost/analytics/widgets', [
            'name' => 'Blocked', 'chart_type' => 'kpi', 'sources' => [['source_field_id' => $fieldId]],
        ])
        ->assertForbidden();
});

it('updates and deletes a widget', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $widgetId = $this->tenant->run(function () use ($admin): int {
        $sources = widgetSources();

        return AnalyticsBuilder::widget(['name' => 'Editable', 'source_field_id' => $sources[0], 'created_by' => $admin->id])->id;
    });
    [$fieldId] = $this->tenant->run(fn (): array => [Widget::query()->with('sources')->findOrFail($widgetId)->sources->first()->source_field_id]);

    $this->actingAsTenant($admin)
        ->put("http://acme.localhost/analytics/widgets/{$widgetId}", [
            'name' => 'Renamed', 'chart_type' => 'line', 'sources' => [['source_field_id' => $fieldId]], 'aggregation' => 'avg',
        ])
        ->assertSessionHasNoErrors();

    expect($this->tenant->run(fn (): string => Widget::query()->findOrFail($widgetId)->name))->toBe('Renamed');

    $this->actingAsTenant($admin)->delete("http://acme.localhost/analytics/widgets/{$widgetId}")->assertSessionHasNoErrors();
    expect($this->tenant->run(fn (): int => Widget::query()->count()))->toBe(0);
});

it('serves chart data to a dashboard viewer but not a contributor', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $widgetId = $this->tenant->run(function () use ($admin): int {
        $sources = widgetSources();
        AnalyticsBuilder::record($sources[2], $admin->id, '2026-01-10', [$sources[0] => 4]);

        return AnalyticsBuilder::widget([
            'name' => 'KPI', 'chart_type' => ChartType::Kpi, 'source_field_id' => $sources[0], 'created_by' => $admin->id,
        ])->id;
    });

    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');
    $this->actingAsTenant($viewer)
        ->getJson("http://acme.localhost/analytics/widgets/{$widgetId}/data")
        ->assertOk()
        ->assertJsonPath('type', 'kpi');

    $contributor = $this->makeUser('contributor', email: 'contributor@acme.test');
    $this->actingAsTenant($contributor)
        ->getJson("http://acme.localhost/analytics/widgets/{$widgetId}/data")
        ->assertForbidden();
});
