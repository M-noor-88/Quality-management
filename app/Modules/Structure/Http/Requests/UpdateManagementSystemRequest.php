<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use App\Modules\Tenancy\Models\Standard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates updating a management system (admin-only). `standard_code` uniqueness ignores the row
 * edited. The chosen standard must come from the central catalog — but the row's *current* value is
 * also accepted, so renaming an MS whose (possibly legacy) standard is no longer in the catalog still
 * works without forcing a change.
 */
final class UpdateManagementSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('managementSystem'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $managementSystem = $this->route('managementSystem');
        $allowed = [...Standard::activeNames(), $managementSystem->standard_code];

        return [
            'name' => ['required', 'string', 'max:150'],
            'standard_code' => [
                'required', 'string', 'max:50',
                Rule::in($allowed),
                Rule::unique('management_systems', 'standard_code')->ignore($managementSystem->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
