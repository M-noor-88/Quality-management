<?php

declare(strict_types=1);

namespace App\Modules\Structure\Jobs;

use App\Modules\Access\Models\User;
use App\Modules\Notifications\Actions\NotifyUserAction;
use App\Modules\Structure\Enums\ScheduleState;
use App\Modules\Structure\Models\ActivitySchedule;
use App\Modules\Structure\Services\ActivityScheduleService;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The daily compliance sweep (Activity Scheduling). Runs once a day; for every tenant it enters the
 * schema (like RefreshPlatformMetricsJob — `to_regclass`-guarded so a not-yet-migrated tenant is
 * skipped) and evaluates each active schedule on an open activity:
 *
 *   - roll the due date forward past any cycle already satisfied by a data-entry record;
 *   - if the current cycle is **overdue** (deadline passed, no record) → warn the department once;
 *   - else if it's in the **reminder lead window** → remind the department once.
 *
 * Idempotent: `last_warned_for` / `last_reminded_for` hold the due-date already notified, so re-running
 * the same day sends nothing new. The schedule's own bookkeeping writes are wrapped in `withoutEvents`
 * so they never spam the audit log (only the Admin's edits are audited). In-app only (R-9): each
 * recipient gets a bell notification, no email.
 */
final class SendActivityRemindersJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(ActivityScheduleService $service, NotifyUserAction $notify): void
    {
        Tenant::query()->each(function (Tenant $tenant) use ($service, $notify): void {
            $tenant->run(function () use ($service, $notify): void {
                if ($this->tableExists('activity_schedules')) {
                    $this->processTenant($service, $notify);
                }
            });
        });
    }

    private function processTenant(ActivityScheduleService $service, NotifyUserAction $notify): void
    {
        $schedules = ActivitySchedule::query()
            ->where('is_active', true)
            ->whereHas('activity', fn (Builder $q): Builder => $q->where('status', 'open'))
            ->with('activity.process.department')
            ->get();

        foreach ($schedules as $schedule) {
            // Roll-forward may move the pointer + reset stamps; keep those bookkeeping writes silent.
            $state = ActivitySchedule::withoutEvents(fn (): ScheduleState => $service->evaluate($schedule, persist: true));
            $due = $schedule->next_due_on->toDateString();

            $warn = $state === ScheduleState::Overdue && $this->stamp($schedule->last_warned_for) !== $due;
            $remind = $state === ScheduleState::DueSoon && $this->stamp($schedule->last_reminded_for) !== $due;

            if (! $warn && ! $remind) {
                continue;
            }

            $this->notifyDepartment($notify, $schedule, $warn ? ScheduleState::Overdue : ScheduleState::DueSoon);

            ActivitySchedule::withoutEvents(function () use ($schedule, $warn): void {
                $column = $warn ? 'last_warned_for' : 'last_reminded_for';
                $schedule->{$column} = $schedule->next_due_on;
                $schedule->save();
            });
        }
    }

    /** Send the reminder/warning to every active user in the activity's department. */
    private function notifyDepartment(NotifyUserAction $notify, ActivitySchedule $schedule, ScheduleState $state): void
    {
        $department = $schedule->activity?->process?->department;
        if ($department === null) {
            return;
        }

        $payload = $this->payload($schedule, $state);

        User::query()
            ->where('status', 'active')
            ->whereHas('departments', fn (Builder $q): Builder => $q->whereKey($department->id))
            ->get()
            ->each(fn (User $user) => $notify->execute($user, $payload));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ActivitySchedule $schedule, ScheduleState $state): array
    {
        $name = (string) $schedule->activity?->name;
        $department = (string) $schedule->activity?->process?->department?->name;
        $due = $schedule->next_due_on->toFormattedDateString();
        $url = "/data-entry/activities/{$schedule->activity_id}";

        return $state === ScheduleState::Overdue
            ? [
                'type' => 'activity_overdue',
                'title' => $name,
                'message' => "\"{$name}\" is overdue — was due {$due} ({$department} department).",
                'activityId' => $schedule->activity_id,
                'url' => $url,
            ]
            : [
                'type' => 'activity_due_soon',
                'title' => $name,
                'message' => "\"{$name}\" is due {$due} ({$department} department).",
                'activityId' => $schedule->activity_id,
                'url' => $url,
            ];
    }

    private function stamp(?Carbon $date): ?string
    {
        return $date?->toDateString();
    }

    private function tableExists(string $table): bool
    {
        // Resolves within the current (tenant) search_path.
        return DB::selectOne('SELECT to_regclass(?) AS reg', [$table])->reg !== null;
    }
}
