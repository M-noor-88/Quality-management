<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Models\Department;
use App\Modules\Analytics\Services\OverviewMetrics;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Enums\ScheduleFrequency;
use App\Modules\Structure\Enums\ScheduleState;
use App\Modules\Structure\Models\ActivitySchedule;
use App\Modules\Structure\Services\ActivityScheduleService;
use Illuminate\Support\Carbon;
use Tests\Support\AnalyticsBuilder;

/*
| Activity Scheduling — a recurring cadence on an activity drives department reminders + overdue
| warnings, and a data-entry record for the cycle satisfies it (auto, chosen model). Overdue/due-soon
| are derived live (never stored). Admin-only to set. Reflected on the org dashboard, department-scoped.
*/

afterEach(fn () => Carbon::setTestNow());

/** Build an activity and return its id + department id (one dept per numericActivity). */
function scheduleScope(): array
{
    $a = AnalyticsBuilder::numericActivity();

    return ['activityId' => $a['activity']->id, 'deptId' => (int) Department::query()->value('id')];
}

it('derives on-track / due-soon / overdue from the current cycle', function () {
    Carbon::setTestNow('2026-02-25');
    $adminId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    [$onTrack, $dueSoon, $overdue] = $this->tenant->run(function () use ($adminId): array {
        $scope = scheduleScope();
        $service = app(ActivityScheduleService::class);

        $state = fn (string $due): ScheduleState => $service->evaluate(new ActivitySchedule([
            'activity_id' => $scope['activityId'], 'frequency' => 'monthly', 'next_due_on' => $due,
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $adminId,
        ]));

        return [$state('2026-06-30'), $state('2026-02-28'), $state('2026-02-20')];
    });

    expect($onTrack)->toBe(ScheduleState::OnTrack); // far future
    expect($dueSoon)->toBe(ScheduleState::DueSoon);  // due in 3 days, within the lead window
    expect($overdue)->toBe(ScheduleState::Overdue);  // deadline passed, no record
});

it('rolls the schedule forward once a data-entry record satisfies the cycle', function () {
    Carbon::setTestNow('2026-02-25');
    $adminId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    [$state, $nextDue] = $this->tenant->run(function () use ($adminId): array {
        $scope = scheduleScope();
        // A record dated in February satisfies the February cycle.
        AnalyticsBuilder::record($scope['activityId'], $adminId, '2026-02-15', []);

        $schedule = new ActivitySchedule([
            'activity_id' => $scope['activityId'], 'frequency' => 'monthly', 'next_due_on' => '2026-02-28',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $adminId,
        ]);
        $state = app(ActivityScheduleService::class)->evaluate($schedule);

        return [$state, $schedule->next_due_on->toDateString()];
    });

    expect($state)->toBe(ScheduleState::OnTrack);  // February done → nothing due
    expect($nextDue)->toBe('2026-03-28');          // pointer advanced to the next cycle
});

it('lets an admin save then remove an activity schedule (upsert)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = $this->tenant->run(fn (): int => scheduleScope()['activityId']);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/schedule", [
            'frequency' => 'monthly', 'next_due_on' => '2026-03-31', 'reminder_lead_days' => 5, 'is_active' => true,
        ])->assertRedirect();

    $schedule = $this->tenant->run(fn () => ActivitySchedule::query()->where('activity_id', $activityId)->first());
    expect($schedule->frequency->value)->toBe('monthly');
    expect($schedule->reminder_lead_days)->toBe(5);

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/structure/activities/{$activityId}/schedule")
        ->assertRedirect();
    expect($this->tenant->run(fn (): int => ActivitySchedule::query()->count()))->toBe(0);
});

it('forbids a non-admin from scheduling an activity', function () {
    $scope = $this->tenant->run(fn (): array => scheduleScope());
    $auditor = $this->makeUser('auditor', [$scope['deptId']], 'auditor@acme.test');

    $this->actingAsTenant($auditor)
        ->post("http://acme.localhost/structure/activities/{$scope['activityId']}/schedule", [
            'frequency' => 'monthly', 'next_due_on' => '2026-03-31', 'reminder_lead_days' => 3,
        ])->assertForbidden();

    expect($this->tenant->run(fn (): int => ActivitySchedule::query()->count()))->toBe(0);
});

it('re-anchoring the deadline clears the notify stamps', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = $this->tenant->run(function () use ($admin): int {
        $scope = scheduleScope();
        ActivitySchedule::create([
            'activity_id' => $scope['activityId'], 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-28',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
            'last_reminded_for' => '2026-02-28', 'last_warned_for' => '2026-02-28',
        ]);

        return $scope['activityId'];
    });

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/schedule", [
            'frequency' => 'monthly', 'next_due_on' => '2026-03-31', 'reminder_lead_days' => 3, 'is_active' => true,
        ])->assertRedirect();

    $schedule = $this->tenant->run(fn () => ActivitySchedule::query()->where('activity_id', $activityId)->first());
    expect($schedule->last_reminded_for)->toBeNull();
    expect($schedule->last_warned_for)->toBeNull();
});

it('surfaces overdue + due-soon schedules on the org overview (admin sees all)', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $scope = scheduleScope();
        ActivitySchedule::create([
            'activity_id' => $scope['activityId'], 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-20',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);
    });

    $overview = $this->tenant->run(fn (): array => app(OverviewMetrics::class)->forUser($admin->fresh()));

    expect($overview['schedule']['overdue'])->toBe(1);
    expect($overview['schedule']['dueSoon'])->toBe(0);
    expect($overview['schedule']['items'])->toHaveCount(1);
    expect($overview['schedule']['items'][0]['state'])->toBe('overdue');
});

it('scopes the overview schedule to the manager’s own department (AC-6)', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $otherDeptId = $this->tenant->run(function () use ($admin): int {
        // Dept A (from numericActivity) gets an overdue schedule.
        $scope = scheduleScope();
        ActivitySchedule::create([
            'activity_id' => $scope['activityId'], 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-20',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);

        // Dept B gets its own activity + overdue schedule.
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Safety', 'standard_code' => 'ISO 45001'])->id;
        $deptB = app(CreateDepartmentAction::class)->execute(['name' => 'Ops', 'code' => 'OPS'])->id;
        $proc = app(CreateProcessAction::class)->execute(['management_system_id' => $ms, 'department_id' => $deptB, 'name' => 'Drills', 'code' => 'PRC-9'])->id;
        $act = app(CreateActivityAction::class)->execute(['process_id' => $proc, 'name' => 'Drill', 'code' => 'ACT-9']);
        ActivitySchedule::create([
            'activity_id' => $act->id, 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-20',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);

        return $deptB;
    });

    // A manager scoped to Dept B only sees Dept B's one overdue schedule, not Dept A's.
    $manager = $this->makeUser('manager', [$otherDeptId], 'mgr@acme.test');
    $overview = $this->tenant->run(fn (): array => app(OverviewMetrics::class)->forUser($manager->fresh()));

    expect($overview['schedule']['overdue'])->toBe(1);
    expect($overview['schedule']['items'][0]['department'])->toBe('Ops');
});

it('carries each activity’s live due date + posture onto the Data Entry index', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $scope = scheduleScope();
        ActivitySchedule::create([
            'activity_id' => $scope['activityId'], 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-20',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/data-entry')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('DataEntry/Index')
            ->where('activities.0.scheduleState', 'overdue')
            ->where('activities.0.dueOn', '2026-02-20'));
});

it('ignores a deactivated schedule on the Data Entry index, and never writes on a page view', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $scope = scheduleScope();
        // Deactivated, and long past its deadline — so a page view that ignored `is_active` would
        // paint it overdue, and one that rolled it forward would move the stored pointer.
        ActivitySchedule::create([
            'activity_id' => $scope['activityId'], 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2025-12-31',
            'reminder_lead_days' => 3, 'is_active' => false, 'created_by' => $admin->id,
        ]);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/data-entry')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('activities.0.scheduleState', null)
            ->where('activities.0.dueOn', null));

    // The stored pointer is untouched by the read — the reminder job owns advancing it.
    $stored = $this->tenant->run(fn () => ActivitySchedule::query()->first());
    expect($stored->next_due_on->toDateString())->toBe('2025-12-31');
});
