<?php

declare(strict_types=1);

namespace App\Modules\Structure\Services;

use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Structure\Enums\ScheduleState;
use App\Modules\Structure\Models\ActivitySchedule;
use Illuminate\Support\Carbon;

/**
 * The compliance engine behind activity schedules. A cycle is **satisfied** when a data-entry record
 * exists for the period its due date falls in — the record IS the proof of performance (chosen model:
 * auto-from-data-entry). `rollForward` advances `next_due_on` past every satisfied cycle so it always
 * points at the earliest cycle still needing a record (handles on-time and late completion), and
 * `evaluate` turns that into a live state (overdue / due-soon / on-track). Shared by the daily reminder
 * job (which persists the roll-forward) and the dashboard compliance card (which computes it read-only).
 */
final class ActivityScheduleService
{
    /** Safety cap on the roll-forward loop (a schedule can't skip more than this many satisfied cycles). */
    private const ROLL_GUARD = 240;

    /** True when a data-entry record exists in the current cycle's window (the activity was performed). */
    public function isSatisfied(ActivitySchedule $schedule): bool
    {
        $start = $schedule->frequency->cycleStart($schedule->next_due_on);
        $end = $schedule->frequency->cycleEnd($schedule->next_due_on);

        return ActivityRecord::query()
            ->where('activity_id', $schedule->activity_id)
            ->whereBetween('period_date', [$start->toDateString(), $end->toDateString()])
            ->exists();
    }

    /**
     * Advance `next_due_on` past every already-satisfied cycle so it points at the earliest cycle that
     * still needs a record. Resets the notify stamps whenever the due date moves (a new deadline can be
     * reminded/warned afresh). Persists only when asked — the job saves, the dashboard stays read-only.
     */
    public function rollForward(ActivitySchedule $schedule, bool $persist): void
    {
        $moved = false;
        $guard = 0;
        while ($guard++ < self::ROLL_GUARD && $this->isSatisfied($schedule)) {
            $schedule->next_due_on = $schedule->frequency->advance($schedule->next_due_on);
            $schedule->last_reminded_for = null;
            $schedule->last_warned_for = null;
            $moved = true;
        }

        if ($moved && $persist) {
            $schedule->save();
        }
    }

    /**
     * The schedule's live state after rolling forward to the current open cycle. `$persist` writes the
     * rolled-forward pointer (the job) or computes it in memory (the dashboard). "Due today, no record"
     * is still Due-soon (a last chance); Overdue is strictly past the deadline.
     */
    public function evaluate(ActivitySchedule $schedule, bool $persist = false): ScheduleState
    {
        $this->rollForward($schedule, $persist);

        // After rolling forward, the current cycle has no record (else it would have advanced past it).
        $today = Carbon::today();
        $due = $schedule->next_due_on;

        if ($due->lt($today)) {
            return ScheduleState::Overdue;
        }
        if ($today->gte($schedule->remindFrom())) {
            return ScheduleState::DueSoon;
        }

        return ScheduleState::OnTrack;
    }
}
