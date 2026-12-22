<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates updating a process. The IMS pair (management system + department) stays
 * mandatory (D8); `code` uniqueness is per management system and ignores the row edited.
 */
final class UpdateProcessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('process'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('process')->getKey();

        return [
            'management_system_id' => ['required', 'integer', 'exists:management_systems,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('processes', 'code')
                    ->where(fn ($query) => $query->where('management_system_id', $this->integer('management_system_id')))
                    ->ignore($id),
            ],
        ];
    }
}
