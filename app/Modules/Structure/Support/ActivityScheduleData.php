<?php

declare(strict_types=1);

namespace App\Modules\Structure\Support;

use App\Modules\Structure\Enums\ScheduleFrequency;
use App\Modules\Structure\Models\ActivitySchedule;

/**
 * Serializes an activity's schedule (and the frequency options) into the camelCased shape the
 * Activity page's Schedule panel consumes. Presentation only.
 */
final class ActivityScheduleData
{
    /**
     * @return array<string, mixed>|null null when the activity has no schedule
     */
    public static function forActivity(int $activityId): ?array
    {
        $schedule = ActivitySchedule::query()->where('activity_id', $activityId)->first();

        return $schedule === null ? null : self::one($schedule);
    }

    /**
     * @return array<string, mixed>
     */
    public static function one(ActivitySchedule $schedule): array
    {
        return [
            'frequency' => $schedule->frequency->value,
            'nextDueOn' => $schedule->next_due_on->toDateString(),
            'reminderLeadDays' => $schedule->reminder_lead_days,
            'isActive' => $schedule->is_active,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function frequencyOptions(): array
    {
        return array_map(
            static fn (ScheduleFrequency $f): array => ['value' => $f->value, 'label' => $f->label()],
            ScheduleFrequency::cases(),
        );
    }
}
