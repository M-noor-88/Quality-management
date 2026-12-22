<?php

declare(strict_types=1);

namespace App\Modules\Formula\Http\Requests;

use App\Modules\Formula\Models\CalculatedField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates a live-preview request (admin-only). Carries the draft `expression`, optional
 * `sample_values` (technical_name → number for what-if evaluation), and an optional
 * `exclude_formula_id` so editing an existing formula doesn't resolve to itself.
 */
final class PreviewFormulaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('preview', CalculatedField::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expression' => ['required', 'string', 'max:2000'],
            'sample_values' => ['sometimes', 'array'],
            'sample_values.*' => ['nullable', 'numeric'],
            'exclude_formula_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
