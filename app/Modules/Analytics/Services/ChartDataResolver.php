<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Enums\AggregationType;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\TimeFilter;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Models\WidgetSource;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Services\FormulaEvaluator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns a widget into an ApexCharts-friendly payload (Arch §8.1, ported + extended). A widget has
 * one OR MORE sources (`widget_sources`); each becomes a series (line/bar), a column (table), a
 * slice (pie) or a KPI tile. For each source, FIELD inputs aggregate `field_values.numeric_value`
 * in PostgreSQL (Arch §8.3); CALCULATED inputs go through FormulaEvaluator::evaluateForPeriod per
 * period, then fold in PHP. The widget's `aggregation` applies to every source.
 *
 * Records are bucketed along time by the requested grouping (a runtime filter — falls back to the
 * widget's default `time_filter`). `all_time` keeps each period_date as its own bucket. Tenant
 * isolation is structural (the tenant search_path).
 */
final class ChartDataResolver
{
    /** Runtime period-date range (Y-m-d), set per resolve() call; null = unbounded. */
    private ?string $from = null;

    private ?string $to = null;

    /** Runtime scope filters (dashboard DashboardFilter) — null = no constraint. */
    private ?int $departmentId = null;

    private ?int $managementSystemId = null;

    public function __construct(private readonly FormulaEvaluator $evaluator) {}

    /**
     * @param  array<string, mixed>  $filters  optional runtime filters: `time_filter`, `from`, `to`.
     * @return array<string, mixed>
     */
    public function resolve(Widget $widget, array $filters = []): array
    {
        $timeFilter = $this->timeFilter($widget, $filters);
        $this->from = $this->dateFilter($filters, 'from');
        $this->to = $this->dateFilter($filters, 'to');
        $this->departmentId = $this->intFilter($filters, 'department_id');
        $this->managementSystemId = $this->intFilter($filters, 'management_system_id');
        /** @var list<WidgetSource> $sources */
        $sources = $widget->sources()->with(['field', 'calculatedField'])->get()->all();

        $format = $this->format($sources);
        $soleField = $this->soleField($sources);

        // A file source is meaningful only as a Table of download links (Feature B); on any other
        // chart it has nothing to aggregate, so return an empty shape and let the builder steer to a
        // Table (a hint says so). This also stops a file field from being counted as a bogus series.
        if ($soleField?->type === FieldType::File && $widget->chart_type !== ChartType::Table) {
            return $this->emptyShape($widget->chart_type, $format);
        }

        return match ($widget->chart_type) {
            ChartType::Kpi => ['type' => 'kpi', 'format' => $format, ...$this->kpi($widget, $sources, $timeFilter)],
            ChartType::Line => ['type' => 'line', 'format' => $format, ...$this->timeSeries($widget, $sources, $timeFilter)],
            ChartType::Bar => $this->bar($widget, $sources, $timeFilter, $soleField, $format),
            ChartType::Pie => ['type' => 'pie', 'format' => $format, ...$this->pie($widget, $sources, $timeFilter)],
            ChartType::Table => ['type' => 'table', 'format' => $format, ...$this->table($widget, $sources, $timeFilter)],
        };
    }

    /**
     * One tile per source — its latest bucket's value (Arch §8.1 "KPI = latest period").
     *
     * @param  list<WidgetSource>  $sources
     * @return array{tiles: list<array{label: string, value: float|null, period: string|null}>}
     */
    private function kpi(Widget $widget, array $sources, TimeFilter $timeFilter): array
    {
        $tiles = [];
        foreach ($sources as $source) {
            $buckets = $this->sourceBuckets($widget, $source, $timeFilter);
            $period = $buckets === [] ? null : (string) array_key_last($buckets);
            $tiles[] = [
                'label' => $this->label($source),
                'value' => $period === null ? null : $buckets[$period],
                'period' => $period,
            ];
        }

        return ['tiles' => $tiles];
    }

    /**
     * One series per source, aligned to the union of all sources' buckets.
     *
     * @param  list<WidgetSource>  $sources
     * @return array{categories: list<string>, series: list<array{name: string, data: list<float|null>}>}
     */
    private function timeSeries(Widget $widget, array $sources, TimeFilter $timeFilter): array
    {
        $perSource = $this->bucketsBySource($widget, $sources, $timeFilter);
        $categories = $this->unionCategories($perSource);

        $series = [];
        foreach ($sources as $index => $source) {
            $buckets = $perSource[$index];
            $series[] = [
                'name' => $this->label($source),
                'data' => array_map(static fn (string $cat): ?float => $buckets[$cat] ?? null, $categories),
            ];
        }

        return ['categories' => $categories, 'series' => $series];
    }

    /**
     * A bar of a single categorical field is a value breakdown (one bar per distinct value, tagged
     * `distribution` so the chart shows each bar's share %); anything else is the normal time-series.
     *
     * @param  list<WidgetSource>  $sources
     * @return array<string, mixed>
     */
    private function bar(Widget $widget, array $sources, TimeFilter $timeFilter, ?Field $soleField, string $format): array
    {
        if ($soleField !== null && $soleField->type->isCategorical()) {
            $breakdown = $this->valueBreakdown($soleField);

            return [
                'type' => 'bar',
                'format' => 'number',
                'distribution' => true,
                'categories' => $breakdown['labels'],
                'series' => [['name' => $soleField->name, 'data' => $breakdown['values']]],
            ];
        }

        return ['type' => 'bar', 'format' => $format, ...$this->timeSeries($widget, $sources, $timeFilter)];
    }

    /**
     * A single categorical field's value distribution (one source, tagged `distribution` so the pie
     * shows each slice's share %); otherwise one slice per source (its total over the range).
     *
     * @param  list<WidgetSource>  $sources
     * @return array{labels: list<string>, values: list<float>}
     */
    private function pie(Widget $widget, array $sources, TimeFilter $timeFilter): array
    {
        $field = $this->soleField($sources);
        if ($field !== null && $field->type->isCategorical()) {
            return ['distribution' => true, ...$this->valueBreakdown($field)];
        }

        $labels = [];
        $values = [];
        foreach ($sources as $source) {
            $buckets = $this->sourceBuckets($widget, $source, $timeFilter);
            $labels[] = $this->label($source);
            $values[] = array_sum(array_map(static fn (?float $v): float => $v ?? 0.0, array_values($buckets)));
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * A single-field table gets a purpose-built shape: a **file** field lists its uploads as
     * download links; a field that **requires evidence** lists each record's value beside its
     * evidence link; a **categorical** field is a value breakdown (Value / Count / Share %).
     * Everything else (numeric, multi-source) is the period-row table.
     *
     * @param  list<WidgetSource>  $sources
     * @return array<string, mixed>
     */
    private function table(Widget $widget, array $sources, TimeFilter $timeFilter): array
    {
        $field = $this->soleField($sources);
        if ($field !== null) {
            if ($field->type === FieldType::File) {
                return $this->fileTable($widget, $field);
            }
            if ($field->requires_evidence) {
                return $this->evidenceTable($widget, $field);
            }
            if ($field->type->isCategorical()) {
                return $this->breakdownTable($field);
            }
        }

        $perSource = $this->bucketsBySource($widget, $sources, $timeFilter);
        $categories = $this->unionCategories($perSource);

        $rows = [];
        foreach ($categories as $category) {
            $row = [$category];
            foreach ($sources as $index => $source) {
                $row[] = $perSource[$index][$category] ?? null;
            }
            $rows[] = $row;
        }

        $columns = ['Period', ...array_map($this->label(...), $sources)];

        return ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * Compute each source's bucket map once, keyed by source index.
     *
     * @param  list<WidgetSource>  $sources
     * @return array<int, array<string, float|null>>
     */
    private function bucketsBySource(Widget $widget, array $sources, TimeFilter $timeFilter): array
    {
        $out = [];
        foreach ($sources as $index => $source) {
            $out[$index] = $this->sourceBuckets($widget, $source, $timeFilter);
        }

        return $out;
    }

    /**
     * The sorted union of all sources' bucket labels (the shared time axis).
     *
     * @param  array<int, array<string, float|null>>  $perSource
     * @return list<string>
     */
    private function unionCategories(array $perSource): array
    {
        $categories = [];
        foreach ($perSource as $buckets) {
            foreach (array_keys($buckets) as $bucket) {
                $categories[$bucket] = true;
            }
        }
        ksort($categories);

        return array_map('strval', array_keys($categories));
    }

    /**
     * One source's value per time bucket (ordered), routed to the field or calc path.
     *
     * @return array<string, float|null>
     */
    private function sourceBuckets(Widget $widget, WidgetSource $source, TimeFilter $timeFilter): array
    {
        return $source->isCalculatedSource()
            ? $this->calcBuckets($widget, $source->calculatedField, $timeFilter)
            : $this->fieldBuckets($widget, $source->field, $timeFilter);
    }

    /**
     * DB-side aggregation of a field's numeric_value per time bucket (COUNT works for any type).
     *
     * @return array<string, float|null>
     */
    private function fieldBuckets(Widget $widget, ?Field $field, TimeFilter $timeFilter): array
    {
        if ($field === null) {
            return [];
        }

        $aggregation = $this->aggregationFor($widget, $field);
        $bucket = $timeFilter->bucketExpression('ar.period_date');
        $isCount = $aggregation === AggregationType::Count;
        $column = $isCount ? '*' : 'fv.numeric_value';

        $query = DB::table('activity_records as ar')
            ->join('field_values as fv', 'fv.activity_record_id', '=', 'ar.id')
            ->where('ar.activity_id', $field->activity_id)
            ->where('fv.field_id', $field->id);

        if (! $isCount) {
            $query->whereNotNull('fv.numeric_value');
        }

        $this->applyDateRange($query, 'ar.period_date');
        $this->applyScopeConstraint($query, 'ar.activity_id');

        $rows = $query
            ->selectRaw("{$bucket} as bucket, {$aggregation->sqlFunction()}({$column}) as value")
            ->groupByRaw($bucket)
            ->orderByRaw($bucket)
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row->bucket] = $row->value === null ? null : (float) $row->value;
        }

        return $out;
    }

    /**
     * Evaluate the calc per distinct period_date, then fold the per-period results into time
     * buckets in PHP (each value is produced by the engine, not a column).
     *
     * @return array<string, float|null>
     */
    private function calcBuckets(Widget $widget, ?CalculatedField $calc, TimeFilter $timeFilter): array
    {
        if ($calc === null) {
            return [];
        }

        $periodsQuery = DB::table('activity_records')
            ->where('activity_id', $calc->activity_id)
            ->distinct()
            ->orderBy('period_date');
        $this->applyDateRange($periodsQuery, 'period_date');
        $this->applyScopeConstraint($periodsQuery, 'activity_id');
        $periods = $periodsQuery->pluck('period_date');

        /** @var array<string, list<float>> $grouped */
        $grouped = [];
        foreach ($periods as $period) {
            $date = Carbon::parse($period)->toDateString();
            $value = $this->evaluator->evaluateForPeriod($calc, $date);

            if ($value === null) {
                continue;
            }

            $grouped[$timeFilter->bucketOf($date)][] = $value;
        }

        ksort($grouped);

        $aggregation = $widget->aggregation ?? AggregationType::Sum;

        return array_map(static fn (array $values): ?float => $aggregation->fold($values), $grouped);
    }

    /**
     * Count of records per distinct value of a categorical field — the shared engine behind the pie,
     * bar and table breakdowns. Values order alphabetically by default (SQL); a boolean instead maps
     * true/false to Yes/No and shows Yes first. Respects the active date range + dashboard scope.
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    private function valueBreakdown(Field $field): array
    {
        $query = DB::table('field_values as fv')
            ->join('activity_records as ar', 'ar.id', '=', 'fv.activity_record_id')
            ->where('ar.activity_id', $field->activity_id)
            ->where('fv.field_id', $field->id);
        $this->applyDateRange($query, 'ar.period_date');
        $this->applyScopeConstraint($query, 'ar.activity_id');

        $rows = $query
            ->selectRaw("fv.value->>'v' as label, count(*) as value")
            ->groupByRaw("fv.value->>'v'")
            ->orderByRaw("fv.value->>'v'")
            ->get();

        /** @var list<array{label: string, count: float}> $pairs */
        $pairs = [];
        foreach ($rows as $row) {
            $pairs[] = ['label' => (string) $row->label, 'count' => (float) $row->value];
        }

        if ($field->type === FieldType::Boolean) {
            $pairs = $this->orderBoolean($pairs);
        }

        return [
            'labels' => array_map(fn (array $p): string => $this->displayLabel($p['label'], $field), $pairs),
            'values' => array_map(static fn (array $p): float => $p['count'], $pairs),
        ];
    }

    /**
     * A categorical field as a table: one row per value with its count and share of the total. The
     * Share column is a `percentage` so it renders "40%" while Count stays a plain number.
     *
     * @return array{columns: list<string>, columnFormats: list<string>, rows: list<list<string|float>>}
     */
    private function breakdownTable(Field $field): array
    {
        $breakdown = $this->valueBreakdown($field);
        $total = array_sum($breakdown['values']);

        $rows = [];
        foreach ($breakdown['labels'] as $index => $label) {
            $count = $breakdown['values'][$index];
            $share = $total > 0.0 ? round($count / $total * 100, 1) : 0.0;
            $rows[] = [$label, $count, $share];
        }

        return [
            'columns' => ['Value', 'Count', 'Share'],
            'columnFormats' => ['number', 'number', 'percentage'],
            'rows' => $rows,
        ];
    }

    /**
     * A file field as a table: one row per uploaded file (newest period first), each a download link.
     * The href points at a widget-scoped redirect that mints a fresh signed URL on click, so the
     * cached payload holds only stable ids (never an expiring URL) — Feature B, cache-safe.
     *
     * @return array{columns: list<string>, rows: list<list<mixed>>}
     */
    private function fileTable(Widget $widget, Field $field): array
    {
        $rows = [];
        foreach ($this->recordValues($field) as $value) {
            foreach ($value->evidence as $file) {
                $rows[] = [
                    $value->record?->period_date?->toDateString(),
                    $this->evidenceLink($widget->id, (int) $file->id, (string) $file->original_name),
                ];
            }
        }

        return ['columns' => ['Period', 'File'], 'rows' => $rows];
    }

    /**
     * A field that requires evidence as a table: each record's value beside its evidence link.
     *
     * @return array{columns: list<string>, rows: list<list<mixed>>}
     */
    private function evidenceTable(Widget $widget, Field $field): array
    {
        $rows = [];
        foreach ($this->recordValues($field) as $value) {
            $file = $value->evidence->first();
            $rows[] = [
                $value->record?->period_date?->toDateString(),
                $this->displayScalar($value->scalar(), $field),
                $file === null ? null : $this->evidenceLink($widget->id, (int) $file->id, (string) $file->original_name),
            ];
        }

        return ['columns' => ['Period', $field->name, 'Evidence'], 'rows' => $rows];
    }

    /**
     * A field's stored values (with their record + live evidence), newest record-period first,
     * within the active date range/scope — the shared read behind the file and evidence tables.
     *
     * @return Collection<int, FieldValue>
     */
    private function recordValues(Field $field): Collection
    {
        return FieldValue::query()
            ->where('field_id', $field->id)
            ->whereHas('record', fn (EloquentBuilder $q) => $this->constrainRecords($q, $field))
            ->with(['record:id,period_date', 'evidence'])
            ->get()
            ->sortByDesc(static fn (FieldValue $v): string => (string) ($v->record?->period_date?->toDateString() ?? ''))
            ->values();
    }

    /**
     * Constrain an activity_records subquery to the field's activity + the active date range/scope.
     */
    private function constrainRecords(EloquentBuilder $query, Field $field): void
    {
        $query->where('activity_id', $field->activity_id);
        $this->applyDateRange($query, 'period_date');
        $this->applyScopeConstraint($query, 'activity_id');
    }

    /**
     * A table link cell to a widget-scoped evidence redirect (mints a fresh signed URL on click).
     *
     * @return array{href: string, label: string}
     */
    private function evidenceLink(int $widgetId, int $evidenceId, string $name): array
    {
        return [
            'href' => "/analytics/widgets/{$widgetId}/evidence/{$evidenceId}",
            'label' => $name,
        ];
    }

    /**
     * Order a boolean breakdown Yes (true) then No (false); anything unexpected trails.
     *
     * @param  list<array{label: string, count: float}>  $pairs
     * @return list<array{label: string, count: float}>
     */
    private function orderBoolean(array $pairs): array
    {
        $rank = ['true' => 0, 'false' => 1];
        usort($pairs, static fn (array $a, array $b): int => ($rank[$a['label']] ?? 2) <=> ($rank[$b['label']] ?? 2));

        return $pairs;
    }

    /** A breakdown label for display — boolean true/false → Yes/No, empty → em dash, else as stored. */
    private function displayLabel(string $raw, Field $field): string
    {
        if ($field->type === FieldType::Boolean) {
            return match ($raw) {
                'true' => 'Yes',
                'false' => 'No',
                '' => '—',
                default => $raw,
            };
        }

        return $raw === '' ? '—' : $raw;
    }

    /** A record's own value for the evidence table — boolean → Yes/No, null → em dash, else string. */
    private function displayScalar(mixed $scalar, Field $field): string
    {
        if ($scalar === null) {
            return '—';
        }
        if ($field->type === FieldType::Boolean) {
            return $scalar ? 'Yes' : 'No';
        }

        return (string) $scalar;
    }

    /**
     * The lone field source (not a calculated field) if the widget has exactly one source; else null.
     *
     * @param  list<WidgetSource>  $sources
     */
    private function soleField(array $sources): ?Field
    {
        return count($sources) === 1 ? $sources[0]->field : null;
    }

    /**
     * An empty payload of the right shape for a chart type (a source that can't feed the chart).
     *
     * @return array<string, mixed>
     */
    private function emptyShape(ChartType $type, string $format): array
    {
        return match ($type) {
            ChartType::Kpi => ['type' => 'kpi', 'format' => $format, 'tiles' => []],
            ChartType::Line => ['type' => 'line', 'format' => $format, 'categories' => [], 'series' => []],
            ChartType::Bar => ['type' => 'bar', 'format' => $format, 'categories' => [], 'series' => []],
            ChartType::Pie => ['type' => 'pie', 'format' => $format, 'labels' => [], 'values' => []],
            ChartType::Table => ['type' => 'table', 'format' => $format, 'columns' => [], 'rows' => []],
        };
    }

    /**
     * The aggregate to apply: the widget's choice, else a sensible default — SUM for numeric
     * fields, COUNT for non-numeric ones (the only aggregate that makes sense for them).
     */
    private function aggregationFor(Widget $widget, Field $field): AggregationType
    {
        return $widget->aggregation
            ?? ($field->type->isNumeric() ? AggregationType::Sum : AggregationType::Count);
    }

    /** A source's display label — the field or calculated-field name. */
    private function label(WidgetSource $source): string
    {
        return $source->isCalculatedSource()
            ? (string) ($source->calculatedField?->name ?? 'Calculated field')
            : (string) ($source->field?->name ?? 'Field');
    }

    /** The output format for the whole widget — taken from its first source (mixed → number). */
    private function format(array $sources): string
    {
        $first = $sources[0] ?? null;
        if ($first === null) {
            return 'number';
        }

        if ($first->isCalculatedSource()) {
            return (string) ($first->calculatedField?->output_type->value ?? 'number');
        }

        return $first->field !== null && $first->field->type->value === 'percentage' ? 'percentage' : 'number';
    }

    /**
     * The requested time grouping (runtime filter) or the widget's stored default.
     *
     * @param  array<string, mixed>  $filters
     */
    private function timeFilter(Widget $widget, array $filters): TimeFilter
    {
        $requested = $filters['time_filter'] ?? null;

        if ($requested instanceof TimeFilter) {
            return $requested;
        }

        return is_string($requested) ? (TimeFilter::tryFrom($requested) ?? $widget->time_filter) : $widget->time_filter;
    }

    /**
     * Read a `Y-m-d` date filter, ignoring anything malformed.
     *
     * @param  array<string, mixed>  $filters
     */
    private function dateFilter(array $filters, string $key): ?string
    {
        $value = $filters[$key] ?? null;

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }

    /**
     * Read a positive-integer filter, ignoring anything else.
     *
     * @param  array<string, mixed>  $filters
     */
    private function intFilter(array $filters, string $key): ?int
    {
        $value = $filters[$key] ?? null;

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * Constrain a query to the active period-date range (`$column` is the period_date column).
     *
     * @param  Builder  $query
     */
    private function applyDateRange($query, string $column): void
    {
        if ($this->from !== null) {
            $query->whereDate($column, '>=', $this->from);
        }
        if ($this->to !== null) {
            $query->whereDate($column, '<=', $this->to);
        }
    }

    /**
     * Constrain a record query to the dashboard's scope filters (department / management system) by
     * restricting to activities whose process matches. A source whose activity falls outside the
     * selected scope contributes nothing — this is how the DashboardFilter recomputes every widget.
     *
     * @param  Builder  $query  $activityIdColumn is the activity_id column on the query
     */
    private function applyScopeConstraint($query, string $activityIdColumn): void
    {
        if ($this->departmentId === null && $this->managementSystemId === null) {
            return;
        }

        $query->whereIn($activityIdColumn, function (Builder $sub): void {
            $sub->select('a.id')
                ->from('activities as a')
                ->join('processes as p', 'p.id', '=', 'a.process_id');

            if ($this->departmentId !== null) {
                $sub->where('p.department_id', $this->departmentId);
            }
            if ($this->managementSystemId !== null) {
                $sub->where('p.management_system_id', $this->managementSystemId);
            }
        });
    }
}
