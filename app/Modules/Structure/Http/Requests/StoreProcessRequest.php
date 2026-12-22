<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use App\Modules\Structure\Models\Process;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates creating a process. Enforces the IMS rule (D8): a process MUST belong to BOTH a
 * management system AND a department — neither is nullable. `code` is unique within the
 * chosen management system.
 */
final class StoreProcessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Process::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'management_system_id' => ['required', 'integer', 'exists:management_systems,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('processes', 'code')->where(
                    fn ($query) => $query->where('management_system_id', $this->integer('management_system_id'))
                ),
            ],
        ];
    }
}
