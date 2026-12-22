<?php

declare(strict_types=1);

namespace App\Modules\Forms\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\RbacGate;
use App\Modules\Forms\Actions\DeleteActivityRecordAction;
use App\Modules\Forms\Actions\StoreActivityRecordAction;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Forms\Http\Requests\StoreActivityRecordRequest;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Support\FieldData;
use App\Modules\Forms\Support\RecordData;
use App\Modules\Forms\Support\RecordFilters;
use App\Modules\Structure\Enums\ActivityStatus;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ActivitySchedule;
use App\Modules\Structure\Services\ActivityScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The operational data-entry loop. The index lists the activities a user may fill (their
 * departments' activities; admins see all). The activity screen pairs a dynamic form with the
 * record history. Every mutation is gated by the ActivityRecordPolicy (permission × department).
 */
final class DataEntryController
{
    public function __construct(
        private readonly RbacGate $rbac,
        private readonly ActivityScheduleService $schedules,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->hasPermission('add'), 403);

        $departmentIds = $user->departmentIds();

        $activities = Activity::query()
            ->with(['process.managementSystem', 'process.department'])
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->filter(fn (Activity $activity): bool => $user->isAdmin()
                || in_array((int) $activity->process?->department_id, $departmentIds, true));

        $fieldCounts = Field::query()->selectRaw('activity_id, count(*) as c')
            ->groupBy('activity_id')->pluck('c', 'activity_id');
        $recordCounts = ActivityRecord::query()->selectRaw('activity_id, count(*) as c')
            ->groupBy('activity_id')->pluck('c', 'activity_id');

        // The active recurring schedules for exactly the activities in scope, so each card can carry
        // its own due date and posture instead of sending the reader to the dashboard to find out.
        $schedules = ActivitySchedule::query()
            ->where('is_active', true)
            ->whereIn('activity_id', $activities->pluck('id')->all())
            ->get()
            ->keyBy('activity_id');

        return Inertia::render('DataEntry/Index', [
            'activities' => $activities->map(function (Activity $activity) use ($fieldCounts, $recordCounts, $schedules): array {
                // Evaluated read-only (`persist: false`): the reminder job owns advancing the pointer,
                // a page view must never write. `next_due_on` is read *after* evaluate() so it reflects
                // the rolled-forward cycle, exactly as the dashboard's compliance card does.
                $schedule = $activity->status === ActivityStatus::Open
                    ? $schedules->get($activity->id)
                    : null;
                $state = $schedule === null ? null : $this->schedules->evaluate($schedule);

                return [
                    'id' => $activity->id,
                    'name' => $activity->name,
                    'code' => $activity->code,
                    'status' => $activity->status->value,
                    'processName' => $activity->process?->name,
                    'managementSystemName' => $activity->process?->managementSystem?->name,
                    'departmentName' => $activity->process?->department?->name,
                    'fieldCount' => (int) ($fieldCounts[$activity->id] ?? 0),
                    'recordCount' => (int) ($recordCounts[$activity->id] ?? 0),
                    'dueOn' => $schedule?->next_due_on->toDateString(),
                    'scheduleState' => $state?->value,
                ];
            })->values(),
        ]);
    }

    public function show(Request $request, Activity $activity): InertiaResponse
    {
        Gate::authorize('viewActivity', [ActivityRecord::class, $activity]);

        $activity->load('process.managementSystem', 'process.department');

        /** @var User $user */
        $user = $request->user();
        $department = (int) $activity->process?->department_id;

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'created_by' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_column(RecordStatus::cases(), 'value'))],
        ]);
        $filters = RecordFilters::fromArray($validated);

        return Inertia::render('DataEntry/Activity', [
            'activity' => [
                'id' => $activity->id,
                'name' => $activity->name,
                'code' => $activity->code,
                'status' => $activity->status->value,
                'processName' => $activity->process?->name,
                'managementSystemName' => $activity->process?->managementSystem?->name,
                'departmentName' => $activity->process?->department?->name,
            ],
            'fields' => FieldData::forActivity($activity->id),
            'records' => RecordData::forActivity($activity->id, $filters),
            'filters' => $filters->toArray(),
            'filterOptions' => RecordData::filterOptions($activity->id),
            'currentUserId' => $user->id,
            'can' => [
                'create' => $this->rbac->allows($user, 'add', $department),
                'editAny' => $this->rbac->allows($user, 'edit', $department),
                'editOwn' => $this->rbac->allows($user, 'edit_own', $department),
                'delete' => $this->rbac->allows($user, 'delete', $department),
                'uploadEvidence' => $this->rbac->allows($user, 'upload_evidence'),
            ],
        ]);
    }

    public function store(StoreActivityRecordRequest $request, Activity $activity, StoreActivityRecordAction $action): RedirectResponse
    {
        $action->execute($activity, $request->validated(), $request->user());

        return back()->with('success', 'Record saved.');
    }

    public function update(StoreActivityRecordRequest $request, ActivityRecord $record, StoreActivityRecordAction $action): RedirectResponse
    {
        $action->execute($record->activity, $request->validated(), $request->user(), $record);

        return back()->with('success', 'Record updated.');
    }

    public function destroy(ActivityRecord $record, DeleteActivityRecordAction $action): RedirectResponse
    {
        Gate::authorize('delete', $record);

        $action->execute($record);

        return back()->with('success', 'Record deleted.');
    }
}
