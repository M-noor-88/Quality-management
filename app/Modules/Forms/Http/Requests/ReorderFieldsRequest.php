<?php

declare(strict_types=1);

namespace App\Modules\Forms\Http\Requests;

use App\Modules\Forms\Models\Field;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates a field reorder batch: the owning activity + the desired order of IDs. The Action
 * ignores any ID outside that activity (Arch §11.3).
 */
final class ReorderFieldsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('reorder', Field::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'activity_id' => ['required', 'integer', 'exists:activities,id'],
            'ordered_ids' => ['array'],
            'ordered_ids.*' => ['integer'],
        ];
    }
}
