<?php

declare(strict_types=1);

namespace App\Modules\Forms\Http\Requests;

use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Rules\UniqueTechnicalName;
use App\Modules\Structure\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates creating a field (admin-only). The activity comes from the route. Only the
 * whitelisted validation inputs (min/max/allowed_values) are accepted — assembled into
 * `validation_rules` by the Action.
 *
 * `technical_name` is **optional**: leave it out and the Action slugs one from the display name.
 * Supply it and it is taken verbatim, because the slug of a non-Latin name is a transliteration
 * nobody wants to type into a formula (`رقم الخلطة` → `rkm_alkhlt`). It is settable at creation
 * only — formulas reference it by name, so it is immutable afterwards (see UpdateFieldRequest).
 */
final class StoreFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Field::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Activity $activity */
        $activity = $this->route('activity');

        return [
            'name' => ['required', 'string', 'max:150'],
            'technical_name' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_]*$/',
                new UniqueTechnicalName($activity->id),
            ],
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'technical_name.regex' => 'Use lowercase letters, digits and underscores, starting with a letter — for example batch_no.',
        ];
    }
}
