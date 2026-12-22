<?php

declare(strict_types=1);

namespace App\Modules\Structure\Actions;

use App\Modules\Structure\Models\ActivitySchedule;

/**
 * Removes an activity's schedule (admin-only) — the activity keeps its data and records; only the
 * recurring cadence + reminders stop. Hard delete (ERD convention).
 */
final class DeleteActivityScheduleAction
{
    public function execute(ActivitySchedule $schedule): void
    {
        $schedule->delete();
    }
}
