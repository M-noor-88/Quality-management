<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Controllers;

use App\Modules\Structure\Actions\DeleteActivityScheduleAction;
use App\Modules\Structure\Actions\SaveActivityScheduleAction;
use App\Modules\Structure\Http\Requests\SaveActivityScheduleRequest;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ActivitySchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The activity schedule (admin-only) — set/clear the recurring cadence that drives reminders and
 * overdue warnings for the activity's department. One schedule per activity, so save is an upsert.
 * Mutations redirect back (the Activity page re-renders the panel from server state).
 */
final class ActivityScheduleController
{
    public function save(SaveActivityScheduleRequest $request, Activity $activity, SaveActivityScheduleAction $action): RedirectResponse
    {
        $action->execute($activity, $request->validated(), $request->user());

        return back()->with('success', 'Schedule saved.');
    }

    public function destroy(Activity $activity, DeleteActivityScheduleAction $action): RedirectResponse
    {
        Gate::authorize('update', $activity);

        $schedule = ActivitySchedule::query()->where('activity_id', $activity->id)->first();
        if ($schedule !== null) {
            $action->execute($schedule);
        }

        return back()->with('success', 'Schedule removed.');
    }
}
