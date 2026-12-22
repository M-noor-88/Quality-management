<?php

declare(strict_types=1);

namespace App\Modules\Formula\Http\Requests;

use App\Modules\Forms\Rules\UniqueTechnicalName;
use App\Modules\Formula\Enums\OutputType;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Structure\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates creating a calculated field (admin-only). The activity comes from the route. The
 * expression's *syntax/semantics* are validated by the engine in the Action — here we only check
 * shape.
 *
 * `technical_name` is **optional**: omit it and the service slugs one from the display name;
 * supply it and it is taken verbatim. This is the identifier other formulas type after `@`, so an
 * author naming a KPI in Arabic needs to choose it rather than inherit a transliteration. It is
 * settable at creation only — `technical_name` is immutable once other formulas may reference it.
 */
final class StoreCalculatedFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', CalculatedField::class);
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
            'expression' => ['required', 'string', 'max:2000'],
            'output_type' => ['sometimes', Rule::enum(OutputType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'technical_name.regex' => 'Use lowercase letters, digits and underscores, starting with a letter — for example strength_ratio.',
        ];
    }
}
