<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use App\Modules\Structure\Models\Process;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates a process reorder batch: the sibling group (management system × department) plus
 * the desired order of IDs. The Action ignores any ID outside that group (Arch §11.3).
 */
final class ReorderProcessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('reorder', Process::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'management_system_id' => ['required', 'integer', 'exists:management_systems,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'ordered_ids' => ['array'],
            'ordered_ids.*' => ['integer'],
        ];
    }
}
