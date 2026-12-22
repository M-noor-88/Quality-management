<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use App\Modules\Structure\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates an activity reorder batch: the owning process plus the desired order of IDs.
 * The Action ignores any ID outside that process (Arch §11.3).
 */
final class ReorderActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('reorder', Activity::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'process_id' => ['required', 'integer', 'exists:processes,id'],
            'ordered_ids' => ['array'],
            'ordered_ids.*' => ['integer'],
        ];
    }
}
