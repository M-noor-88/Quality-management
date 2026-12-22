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
 * Validates creating a widget (admin-only). A widget has one or more `sources`, each binding
 * exactly ONE input — a field OR a calculated field — mirroring the per-row `num_nonnulls(...) = 1`
 * CHECK (R-3); the after-validator rejects a source that binds zero or two. `name` is unique per
 * tenant. `created_by` is the authenticated user, set in the Action — never from the client.
 */
final class StoreWidgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Widget::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('widgets', 'name')],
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
