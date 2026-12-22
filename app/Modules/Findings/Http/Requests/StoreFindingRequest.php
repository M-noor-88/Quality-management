<?php

declare(strict_types=1);

namespace App\Modules\Findings\Http\Requests;

use App\Modules\Findings\Enums\FindingSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Validates raising a finding. The department-scoped `add` authorization is enforced in the
 * controller (against the chosen department), since no Finding exists yet to gate on.
 */
final class StoreFindingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'severity' => ['required', new Enum(FindingSeverity::class)],
            'management_system_id' => ['required', 'integer', Rule::exists('management_systems', 'id')],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'owner_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'clause_ref' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'activity_record_id' => ['nullable', 'integer', Rule::exists('activity_records', 'id')],
        ];
    }
}
