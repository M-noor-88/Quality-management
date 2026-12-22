<?php

declare(strict_types=1);

namespace App\Modules\Formula\Http\Requests;

use App\Modules\Formula\Enums\OutputType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates updating a calculated field (admin-only). `technical_name` is immutable and never
 * accepted from the client; only the name, expression and output type may change.
 */
final class UpdateCalculatedFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('calculatedField'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'expression' => ['required', 'string', 'max:2000'],
            'output_type' => ['sometimes', Rule::enum(OutputType::class)],
        ];
    }
}
