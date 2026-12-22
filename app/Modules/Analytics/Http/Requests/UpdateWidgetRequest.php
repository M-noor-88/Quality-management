<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Requests;

use App\Modules\Analytics\Enums\AggregationType;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\TimeFilter;
use App\Modules\Analytics\Models\Widget;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates updating a widget (admin-only). Same one-or-more-sources / one-input-per-source rule as
 * create (R-3); the name-uniqueness check ignores the widget being edited.
 */
final class UpdateWidgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('widget'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Widget $widget */
        $widget = $this->route('widget');

        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('widgets', 'name')->ignore($widget->id)],
            'chart_type' => ['required', Rule::enum(ChartType::class)],
            'aggregation' => ['nullable', Rule::enum(AggregationType::class)],
            'time_filter' => ['sometimes', Rule::enum(TimeFilter::class)],
            'config' => ['sometimes', 'array'],
            // Presentation only: the chosen chart colour is one of the brand palette tokens (or null).
            'config.color' => ['nullable', 'string', Rule::in(['chart-1', 'chart-2', 'chart-3', 'chart-4', 'chart-5', 'chart-6'])],
            'sources' => ['required', 'array', 'min:1'],
            'sources.*.source_field_id' => ['nullable', 'integer', Rule::exists('fields', 'id')],
            'sources.*.source_calculated_field_id' => ['nullable', 'integer', Rule::exists('calculated_fields', 'id')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach ((array) $this->input('sources', []) as $index => $source) {
                $bound = array_filter(
                    [$source['source_field_id'] ?? null, $source['source_calculated_field_id'] ?? null],
                    static fn ($id): bool => $id !== null && $id !== '',
                );

                if (count($bound) !== 1) {
                    $validator->errors()->add(
                        "sources.{$index}",
                        'Each source must be exactly one input — a field or a calculated field.',
                    );
                }
            }
        });
    }
}
