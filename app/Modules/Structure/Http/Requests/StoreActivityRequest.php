<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use App\Modules\Structure\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates creating an activity under a process. `code` is unique within the process.
 */
final class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Activity::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'process_id' => ['required', 'integer', 'exists:processes,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('activities', 'code')->where(
                    fn ($query) => $query->where('process_id', $this->integer('process_id'))
                ),
            ],
        ];
    }
}
