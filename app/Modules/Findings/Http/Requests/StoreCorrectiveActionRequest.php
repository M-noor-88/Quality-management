<?php

declare(strict_types=1);

namespace App\Modules\Findings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates adding a corrective action to a finding. Authorization (edit in the finding's
 * department) is enforced in the controller via FindingPolicy::update.
 */
final class StoreCorrectiveActionRequest extends FormRequest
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
            'owner_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'root_cause' => ['nullable', 'string'],
            'action_plan' => ['nullable', 'string'],
            'target_date' => ['nullable', 'date'],
        ];
    }
}
