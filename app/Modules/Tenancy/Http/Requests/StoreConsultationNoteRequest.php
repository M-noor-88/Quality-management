<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a consultant's org-level note from the Console. The optional `management_system_id`
 * references a tenant table (not reachable from central validation), so existence is re-checked
 * inside the tenant schema by AddConsultationNoteAction. Assignment scope is enforced in the
 * controller (R2).
 */
final class StoreConsultationNoteRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:5000'],
            'management_system_id' => ['nullable', 'integer'],
        ];
    }
}
