<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates updating an activity. `code` uniqueness is per process and ignores the row
 * edited. The activity stays in its process (moving across processes isn't a Phase 1 need).
 */
final class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('activity'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $activity = $this->route('activity');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('activities', 'code')
                    ->where(fn ($query) => $query->where('process_id', $activity->process_id))
                    ->ignore($activity->getKey()),
            ],
        ];
    }
}
