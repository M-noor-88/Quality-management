<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Support;

use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Models\WidgetSource;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use App\Modules\Formula\Models\CalculatedField;
use Illuminate\Support\Collection;

/**
 * Serializes widgets + the catalog of selectable sources into the flat, camelCased shapes the
 * chart wizard and widget list consume (presentation only; mirrors FieldData / CalculatedFieldData).
 */
final class WidgetData
{
    /**
     * @return array<string, mixed>
     */
    public static function one(Widget $widget): array
    {
        $sources = $widget->sources->map(static fn (WidgetSource $source): array => [
            'kind' => $source->isCalculatedSource() ? 'calculated_field' : 'field',
            'id' => $source->isCalculatedSource() ? $source->source_calculated_field_id : $source->source_field_id,
            'label' => self::sourceLabel($source),
        ])->all();

        return [
            'id' => $widget->id,
            'name' => $widget->name,
            'chartType' => $widget->chart_type->value,
            'sources' => $sources,
            'sourceLabel' => implode(', ', array_map(static fn (array $s): string => (string) $s['label'], $sources)),
            'aggregation' => $widget->aggregation?->value,
            'timeFilter' => $widget->time_filter->value,
            'config' => (object) ($widget->config ?? []),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function forIndex(): Collection
    {
        return Widget::query()
            ->with(['sources.field', 'sources.calculatedField'])
            ->orderBy('name')
            ->get()
            ->map(self::one(...));
    }

    /**
     * Every field + calculated field in the tenant, as selectable chart sources (grouped by
     * activity client-side). `isNumeric` tells the wizard which aggregations make sense.
     *
     * @return list<array<string, mixed>>
     */
    public static function sourceOptions(): array
    {
        $fields = Field::query()
            ->with('activity')
            ->orderBy('activity_id')->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(static fn (Field $field): array => [
                'id' => $field->id,
                'kind' => 'field',
                'label' => $field->name,
                'technicalName' => $field->technical_name,
                'activityId' => $field->activity_id,
                'activityName' => $field->activity?->name,
                'isNumeric' => $field->type->isNumeric(),
                'outputType' => null,
                // Feature A/B builder hints: which field type this is, whether it breaks down by value,
                // and whether it (or its File type) surfaces download links in a Table widget.
                'fieldType' => $field->type->value,
                'isCategorical' => $field->type->isCategorical(),
                'hasFiles' => $field->type === FieldType::File || $field->requires_evidence,
            ]);

        $calcs = CalculatedField::query()
            ->with('activity')
            ->orderBy('activity_id')->orderBy('name')
            ->get()
            ->map(static fn (CalculatedField $calc): array => [
                'id' => $calc->id,
                'kind' => 'calculated_field',
                'label' => $calc->name,
                'technicalName' => $calc->technical_name,
                'activityId' => $calc->activity_id,
                'activityName' => $calc->activity?->name,
                'isNumeric' => true,
                'outputType' => $calc->output_type->value,
                'fieldType' => null,
                'isCategorical' => false,
                'hasFiles' => false,
            ]);

        return [...$fields->all(), ...$calcs->all()];
    }

    private static function sourceLabel(WidgetSource $source): string
    {
        return $source->isCalculatedSource()
            ? (string) ($source->calculatedField?->name ?? 'Calculated field')
            : (string) ($source->field?->name ?? 'Field');
    }
}
