<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Analytics\Enums\AggregationType;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\TimeFilter;
use App\Modules\Analytics\Services\ChartDataResolver;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use Tests\Support\AnalyticsBuilder;

/*
| ChartDataResolver shapes a widget into an ApexCharts-friendly payload. Field sources aggregate
| field_values.numeric_value in PostgreSQL; calc sources go through FormulaEvaluator per period.
| Runs inside the tenant schema (isolation is structural).
*/

it('builds a time-series with DB aggregation bucketed by month', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 3]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-20', [$a['closed']->id => 5]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-05', [$a['closed']->id => 10]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Bar,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('bar');
    expect($payload['format'])->toBe('number');
    expect($payload['categories'])->toBe(['2026-01', '2026-02']);
    expect($payload['series'][0]['data'])->toBe([8.0, 10.0]); // 3 + 5, then 10 (DB SUM)
});

it('keeps each period_date as its own bucket under all_time', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 3]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-20', [$a['closed']->id => 5]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Line,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::AllTime,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['categories'])->toBe(['2026-01-10', '2026-01-20']);
    expect($payload['series'][0]['data'])->toBe([3.0, 5.0]);
});

it('resolves a KPI to the latest period value', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 4]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-05', [$a['closed']->id => 9]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Kpi,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('kpi');
    expect($payload['tiles'][0]['value'])->toBe(9.0);
    expect($payload['tiles'][0]['period'])->toBe('2026-02');
});

it('counts a numeric field with the COUNT aggregation', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 3]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-20', [$a['closed']->id => 5]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Kpi,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Count,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['tiles'][0]['value'])->toBe(2.0); // two records in 2026-01
});

it('evaluates a calculated-field source per period via the engine', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $calc = app(CreateCalculatedFieldAction::class)->execute($a['activity'], [
            'name' => 'Closure Rate', 'expression' => '(closed/total)*100', 'output_type' => 'percentage',
        ]);

        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-01', [$a['closed']->id => 7, $a['total']->id => 10]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-01', [$a['closed']->id => 3, $a['total']->id => 10]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Line,
            'source_calculated_field_id' => $calc->id,
            'time_filter' => TimeFilter::AllTime,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['format'])->toBe('percentage');
    expect($payload['categories'])->toBe(['2026-01-01', '2026-02-01']);
    expect($payload['series'][0]['data'])->toBe([70.0, 30.0]);
});

it('pies a categorical field as its value distribution', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $result = AnalyticsBuilder::dropdownField($a['activity']->id);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$result->id => 'Pass']);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-20', [$result->id => 'Pass']);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-05', [$result->id => 'Fail']);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Pie,
            'source_field_id' => $result->id,
            'time_filter' => TimeFilter::AllTime,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('pie');
    expect($payload['labels'])->toBe(['Fail', 'Pass']); // ordered by value
    expect($payload['values'])->toBe([1.0, 2.0]);
});

it('builds a table of period rows', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 8]);

        $widget = AnalyticsBuilder::widget([
            'name' => 'Closed by month',
            'chart_type' => ChartType::Table,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('table');
    expect($payload['columns'])->toBe(['Period', 'Closed']); // a column per source (the field's name)
    expect($payload['rows'])->toBe([['2026-01', 8.0]]);
});

it('returns an empty shape when the source has no records', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Kpi,
            'source_field_id' => $a['closed']->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['tiles'][0]['value'])->toBeNull();
    expect($payload['tiles'][0]['period'])->toBeNull();
});

it('plots one series per source for a multi-source widget', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 3, $a['total']->id => 10]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-05', [$a['closed']->id => 6, $a['total']->id => 12]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Line,
            'sources' => [
                ['source_field_id' => $a['closed']->id],
                ['source_field_id' => $a['total']->id],
            ],
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['categories'])->toBe(['2026-01', '2026-02']);
    expect($payload['series'])->toHaveCount(2);
    expect($payload['series'][0])->toEqual(['name' => 'Closed', 'data' => [3.0, 6.0]]);
    expect($payload['series'][1])->toEqual(['name' => 'Total', 'data' => [10.0, 12.0]]);
});

it('overrides the time grouping at view time via a runtime filter', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    [$monthly, $yearly] = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 4]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-06-10', [$a['closed']->id => 5]);

        // The widget's stored default is monthly; the viewer asks for yearly.
        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Bar,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);

        $resolver = app(ChartDataResolver::class);

        return [
            $resolver->resolve($widget),
            $resolver->resolve($widget, ['time_filter' => 'yearly']),
        ];
    });

    expect($monthly['categories'])->toBe(['2026-01', '2026-06']); // stored default
    expect($yearly['categories'])->toBe(['2026']);                // runtime override
    expect($yearly['series'][0]['data'])->toBe([9.0]);
});

it('filters to a specific period-date range at view time', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    [$all, $january] = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 4]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-10', [$a['closed']->id => 5]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Bar,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);

        $resolver = app(ChartDataResolver::class);

        return [
            $resolver->resolve($widget),
            $resolver->resolve($widget, ['from' => '2026-01-01', 'to' => '2026-01-31']),
        ];
    });

    expect($all['categories'])->toBe(['2026-01', '2026-02']);
    expect($january['categories'])->toBe(['2026-01']); // February falls outside the range
    expect($january['series'][0]['data'])->toBe([4.0]);
});

/*
| Feature A — value breakdown. A single categorical field on a Pie / Bar / Table is broken down by
| its actual values (each value → a slice / bar / row with its share), tagged `distribution`. A
| boolean maps true/false → Yes/No (Yes first). Feature B — a File field, or a field that requires
| evidence, becomes a Table of download links.
*/

it('bars a categorical field as a value breakdown, not a time-series', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $result = AnalyticsBuilder::dropdownField($a['activity']->id); // Pass / Fail
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$result->id => 'Pass']);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-20', [$result->id => 'Pass']);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-05', [$result->id => 'Fail']);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Bar,
            'source_field_id' => $result->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('bar');
    expect($payload['distribution'])->toBeTrue();
    expect($payload['categories'])->toBe(['Fail', 'Pass']); // one bar per value, not per month
    expect($payload['series'])->toHaveCount(1);
    expect($payload['series'][0]['name'])->toBe('Result');
    expect($payload['series'][0]['data'])->toBe([1.0, 2.0]);
});

it('maps a boolean breakdown to Yes/No with Yes first', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $approved = AnalyticsBuilder::booleanField($a['activity']->id, 'Approved');
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$approved->id => false]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-20', [$approved->id => true]);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-05', [$approved->id => true]);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Pie,
            'source_field_id' => $approved->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('pie');
    expect($payload['distribution'])->toBeTrue();
    expect($payload['labels'])->toBe(['Yes', 'No']); // true first, mapped to Yes/No
    expect($payload['values'])->toBe([2.0, 1.0]);
});

it('tables a categorical field as value / count / share', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $result = AnalyticsBuilder::dropdownField($a['activity']->id); // Pass / Fail
        foreach (['Pass', 'Pass', 'Pass', 'Fail'] as $i => $value) {
            AnalyticsBuilder::record($a['activity']->id, $userId, "2026-01-1{$i}", [$result->id => $value]);
        }

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Table,
            'source_field_id' => $result->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('table');
    expect($payload['columns'])->toBe(['Value', 'Count', 'Share']);
    expect($payload['columnFormats'])->toBe(['number', 'number', 'percentage']);
    expect($payload['rows'])->toBe([
        ['Fail', 1.0, 25.0],
        ['Pass', 3.0, 75.0],
    ]);
});

it('honours the period-date range in a value breakdown', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $january = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $result = AnalyticsBuilder::dropdownField($a['activity']->id);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$result->id => 'Pass']);
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-02-05', [$result->id => 'Fail']);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Pie,
            'source_field_id' => $result->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget, ['from' => '2026-01-01', 'to' => '2026-01-31']);
    });

    expect($january['labels'])->toBe(['Pass']); // February's Fail falls outside the range
    expect($january['values'])->toBe([1.0]);
});

it('returns an empty shape for a file field on a non-table chart', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $doc = AnalyticsBuilder::field($a['activity']->id, 'Doc', FieldType::File);

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Pie,
            'source_field_id' => $doc->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('pie');
    expect($payload['labels'])->toBe([]);
    expect($payload['values'])->toBe([]);
});

it('lists a file field as a table of download links', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $doc = AnalyticsBuilder::field($a['activity']->id, 'Doc', FieldType::File);
        $record = AnalyticsBuilder::record($a['activity']->id, $userId, '2026-03-01', [$doc->id => 1]);
        AnalyticsBuilder::attachEvidence(
            AnalyticsBuilder::fieldValueId($record->id, $doc->id),
            $userId,
            'march-report.pdf',
        );

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Table,
            'source_field_id' => $doc->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['type'])->toBe('table');
    expect($payload['columns'])->toBe(['Period', 'File']);
    expect($payload['rows'])->toHaveCount(1);
    [$period, $link] = $payload['rows'][0];
    expect($period)->toBe('2026-03-01');
    expect($link['label'])->toBe('march-report.pdf');
    expect($link['href'])->toContain('/evidence/');
});

it('tables a field that requires evidence as value + evidence link', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $payload = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $reading = AnalyticsBuilder::field($a['activity']->id, 'Reading', FieldType::Number, requiresEvidence: true);
        $record = AnalyticsBuilder::record($a['activity']->id, $userId, '2026-04-01', [$reading->id => 42]);
        AnalyticsBuilder::attachEvidence(
            AnalyticsBuilder::fieldValueId($record->id, $reading->id),
            $userId,
            'reading.pdf',
        );

        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Table,
            'source_field_id' => $reading->id,
            'created_by' => $userId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($payload['columns'])->toBe(['Period', 'Reading', 'Evidence']);
    $row = $payload['rows'][0];
    expect($row[0])->toBe('2026-04-01');
    expect($row[1])->toBe('42');
    expect($row[2]['label'])->toBe('reading.pdf');
});

it('keeps a value breakdown scoped to its own tenant (AC-5)', function () {
    $acmeUserId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    // Acme: 2 Pass, 1 Fail.
    $acme = $this->tenant->run(function () use ($acmeUserId): array {
        $a = AnalyticsBuilder::numericActivity();
        $result = AnalyticsBuilder::dropdownField($a['activity']->id);
        AnalyticsBuilder::record($a['activity']->id, $acmeUserId, '2026-01-10', [$result->id => 'Pass']);
        AnalyticsBuilder::record($a['activity']->id, $acmeUserId, '2026-01-20', [$result->id => 'Pass']);
        AnalyticsBuilder::record($a['activity']->id, $acmeUserId, '2026-02-05', [$result->id => 'Fail']);

        $widget = AnalyticsBuilder::widget([
            'name' => 'Result breakdown',
            'chart_type' => ChartType::Pie,
            'source_field_id' => $result->id,
            'created_by' => $acmeUserId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    // A second tenant with different records resolves the same-named widget over only its own data.
    $other = $this->provision('Other Co', 'other');
    $otherUserId = $other->run(fn (): int => app(CreateUserAction::class)->execute(
        'Other Admin', 'admin@other.test', 'password',
        (int) Role::query()->where('slug', 'admin')->value('id'), [],
    )->id);

    $otherPayload = $other->run(function () use ($otherUserId): array {
        $a = AnalyticsBuilder::numericActivity();
        $result = AnalyticsBuilder::dropdownField($a['activity']->id);
        AnalyticsBuilder::record($a['activity']->id, $otherUserId, '2026-01-10', [$result->id => 'Fail']);

        $widget = AnalyticsBuilder::widget([
            'name' => 'Result breakdown',
            'chart_type' => ChartType::Pie,
            'source_field_id' => $result->id,
            'created_by' => $otherUserId,
        ]);

        return app(ChartDataResolver::class)->resolve($widget);
    });

    expect($acme['labels'])->toBe(['Fail', 'Pass']);
    expect($acme['values'])->toBe([1.0, 2.0]);
    expect($otherPayload['labels'])->toBe(['Fail']); // only the other tenant's single record
    expect($otherPayload['values'])->toBe([1.0]);
});
