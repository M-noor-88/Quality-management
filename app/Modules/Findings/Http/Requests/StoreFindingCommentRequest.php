<?php

declare(strict_types=1);

namespace App\Modules\Findings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates an org user's reply on a finding thread. The department-scoped `edit` authorization is
 * enforced in the controller (FindingPolicy::update), since posting a comment is a write.
 */
final class StoreFindingCommentRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
