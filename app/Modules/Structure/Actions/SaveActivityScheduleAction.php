<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ActivitySchedule;

/**
 * Creates or updates the (single) schedule on an activity — admin-only, driven from the Activity
 * page. Re-anchoring the deadline or changing the frequency clears the notify stamps so the new
 * due date can be reminded/warned afresh; the original `created_by` is preserved on edit. Audited
 * via the model's LogsActivity (a config change worth a trail).
 */
final class SaveActivityScheduleAction
{
    /**
     * @param  array{frequency: string, next_due_on: string, reminder_lead_days?: int, is_active?: bool}  $data
     */
    public function execute(Activity $activity, array $data, User $actor): ActivitySchedule
    {
        $existing = ActivitySchedule::query()->where('activity_id', $activity->id)->first();

        $reAnchored = $existing === null
            || $existing->next_due_on->toDateString() !== $data['next_due_on']
            || $existing->frequency->value !== $data['frequency'];

        return ActivitySchedule::query()->updateOrCreate(
            ['activity_id' => $activity->id],
            [
                'frequency' => $data['frequency'],
                'next_due_on' => $data['next_due_on'],
                'reminder_lead_days' => $data['reminder_lead_days'] ?? 3,
                'is_active' => $data['is_active'] ?? true,
                'created_by' => $existing->created_by ?? $actor->id,
                ...($reAnchored ? ['last_reminded_for' => null, 'last_warned_for' => null] : []),
            ],
        );
    }
}
