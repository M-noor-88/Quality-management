<?php

declare(strict_types=1);

namespace App\Modules\Forms\Http\Requests;

use App\Modules\Forms\Enums\FieldType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates updating a field (admin-only). `technical_name` and the owning activity are not
 * editable; the type-lock when data exists (R19) is enforced in the Action.
 */
final class UpdateFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('field'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(FieldType::class)],
            'is_required' => ['sometimes', 'boolean'],
            'requires_evidence' => ['sometimes', 'boolean'],
            'show_in_dashboard' => ['sometimes', 'boolean'],
            'show_in_report' => ['sometimes', 'boolean'],
            'min' => ['nullable', 'numeric'],
            'max' => ['nullable', 'numeric'],
            'allowed_values' => ['sometimes', 'array'],
            'allowed_values.*' => ['string', 'max:150'],
        ];
    }
}
