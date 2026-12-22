<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Analytics\Enums\AggregationType;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\TimeFilter;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Services\ChartDataResolver;
use Tests\Support\AnalyticsBuilder;

/*
| AC-5 — widgets and their resolved data are confined to a tenant's schema. Two tenants build the
| same widget (same name) over different records; each resolves against only its own field_values
| and neither sees the other's. Tenant isolation is structural (the tenant search_path).
*/

// Build a "Closed KPI" widget over one record and resolve its value, in the current tenant.
function widgetIsoResolve(int $userId, int $closedValue): float
{
    $a = AnalyticsBuilder::numericActivity();
    AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => $closedValue]);
    $widget = AnalyticsBuilder::widget([
        'name' => 'Closed KPI',
        'chart_type' => ChartType::Kpi,
        'source_field_id' => $a['closed']->id,
        'aggregation' => AggregationType::Sum,
        'time_filter' => TimeFilter::Monthly,
        'created_by' => $userId,
    ]);

    return (float) app(ChartDataResolver::class)->resolve($widget)['tiles'][0]['value'];
}

it('isolates widget definitions and resolved data between tenants', function () {
    $acmeUserId = $this->makeUser('admin', email: 'admin@acme.test')->id;
    $acmeValue = $this->tenant->run(fn (): float => widgetIsoResolve($acmeUserId, 8));

    // A second tenant starts with no widgets of its own.
    $other = $this->provision('Other Co', 'other');
    expect($other->run(fn (): int => Widget::query()->count()))->toBe(0);

    $otherUserId = $other->run(fn (): int => app(CreateUserAction::class)->execute(
        'Other Admin', 'admin@other.test', 'password',
        (int) Role::query()->where('slug', 'admin')->value('id'), [],
    )->id);
    $otherValue = $other->run(fn (): float => widgetIsoResolve($otherUserId, 3));

    // Same widget name, different data → schema-scoped results, no cross-tenant leak.
    expect($acmeValue)->toBe(8.0);
    expect($otherValue)->toBe(3.0);
    expect($this->tenant->run(fn (): int => Widget::query()->count()))->toBe(1);
    expect($other->run(fn (): int => Widget::query()->count()))->toBe(1);
});
