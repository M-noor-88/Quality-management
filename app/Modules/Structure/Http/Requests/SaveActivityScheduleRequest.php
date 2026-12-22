<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use App\Modules\Structure\Enums\ScheduleFrequency;
use App\Modules\Structure\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates saving an activity schedule. Admin-only (StructurePolicy::update on the bound activity —
 * a schedule is a structural setting on the activity, so it rides the same gate). `next_due_on` is
 * the first/next deadline; `reminder_lead_days` is how many days before it the reminder fires.
 */
final class SaveActivityScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity instanceof Activity && Gate::allows('update', $activity);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'frequency' => ['required', Rule::enum(ScheduleFrequency::class)],
            'next_due_on' => ['required', 'date'],
            'reminder_lead_days' => ['required', 'integer', 'min:0', 'max:60'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
