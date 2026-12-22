<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates updating a department (admin-only). `code` uniqueness ignores the row edited.
 */
final class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('department'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $departmentId = $this->route('department')->getKey();

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($departmentId)],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'planned_user_count' => ['integer', 'min:0'],
            'sort_order' => ['integer'],
        ];
    }
}
