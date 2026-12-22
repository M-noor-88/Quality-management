<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Enums\ScheduleFrequency;
use App\Modules\Structure\Jobs\SendActivityRemindersJob;
use App\Modules\Structure\Models\ActivitySchedule;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;
use Tests\Support\AnalyticsBuilder;

/*
| SendActivityRemindersJob is the daily compliance sweep: per tenant, it reminds the department before
| a scheduled activity's deadline and warns them once it's overdue — in-app only (R-9), idempotent, and
| a data-entry record for the cycle silences it. Tenant-isolated (AC-5).
*/

afterEach(fn () => Carbon::setTestNow());

/** The `type`s of a user's in-app notifications (fresh from the tenant schema). */
function notificationTypes(Tenant $tenant, int $userId): array
{
    return $tenant->run(
        fn (): array => User::query()->findOrFail($userId)
            ->notifications->pluck('data')->map(fn (array $d): string => (string) $d['type'])->all(),
    );
}

it('reminds the department before a scheduled activity is due', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test'); // not in the department

    $scope = $this->tenant->run(function () use ($admin): array {
        $a = AnalyticsBuilder::numericActivity();
        ActivitySchedule::create([
            'activity_id' => $a['activity']->id, 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-28',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);

        return ['deptId' => (int) Department::query()->value('id')];
    });
    $member = $this->makeUser('contributor', [$scope['deptId']], 'c@acme.test');

    SendActivityRemindersJob::dispatchSync();

    expect(notificationTypes($this->tenant, (int) $member->id))->toBe(['activity_due_soon']);
    // A user outside the department is not nagged.
    expect(notificationTypes($this->tenant, (int) $admin->id))->toBe([]);
});

it('warns the department once an activity is overdue', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $deptId = $this->tenant->run(function () use ($admin): int {
        $a = AnalyticsBuilder::numericActivity();
        ActivitySchedule::create([
            'activity_id' => $a['activity']->id, 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-20',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);

        return (int) Department::query()->value('id');
    });
    $member = $this->makeUser('contributor', [$deptId], 'c@acme.test');

    SendActivityRemindersJob::dispatchSync();

    expect(notificationTypes($this->tenant, (int) $member->id))->toBe(['activity_overdue']);
});

it('never double-sends the same reminder (idempotent daily sweep)', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $deptId = $this->tenant->run(function () use ($admin): int {
        $a = AnalyticsBuilder::numericActivity();
        ActivitySchedule::create([
            'activity_id' => $a['activity']->id, 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-28',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);

        return (int) Department::query()->value('id');
    });
    $member = $this->makeUser('contributor', [$deptId], 'c@acme.test');

    SendActivityRemindersJob::dispatchSync();
    SendActivityRemindersJob::dispatchSync(); // same day, again

    expect(notificationTypes($this->tenant, (int) $member->id))->toBe(['activity_due_soon']); // still one
});

it('sends nothing and rolls forward when the cycle already has a record', function () {
    Carbon::setTestNow('2026-02-25');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $deptId = $this->tenant->run(function () use ($admin): int {
        $a = AnalyticsBuilder::numericActivity();
        AnalyticsBuilder::record($a['activity']->id, $admin->id, '2026-02-15', []); // February done
        ActivitySchedule::create([
            'activity_id' => $a['activity']->id, 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-28',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $admin->id,
        ]);

        return (int) Department::query()->value('id');
    });
    $member = $this->makeUser('contributor', [$deptId], 'c@acme.test');

    SendActivityRemindersJob::dispatchSync();

    expect(notificationTypes($this->tenant, (int) $member->id))->toBe([]);
    // The pointer advanced to March (February satisfied).
    $schedule = $this->tenant->run(fn () => ActivitySchedule::query()->first());
    expect($schedule->next_due_on->toDateString())->toBe('2026-03-28');
});

it('keeps reminders inside their own tenant (AC-5)', function () {
    Carbon::setTestNow('2026-02-25');

    // Tenant A (acme): a due-soon schedule + a department member.
    $adminA = $this->makeUser('admin', email: 'admin@acme.test');
    $deptA = $this->tenant->run(function () use ($adminA): int {
        $a = AnalyticsBuilder::numericActivity();
        ActivitySchedule::create([
            'activity_id' => $a['activity']->id, 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-28',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $adminA->id,
        ]);

        return (int) Department::query()->value('id');
    });
    $memberA = $this->makeUser('contributor', [$deptA], 'a@acme.test');

    // Tenant B (other): its own due-soon schedule + member.
    $other = $this->provision('Other Co', 'other');
    $memberBId = $other->run(function (): int {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $proc = app(CreateProcessAction::class)->execute(['management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1'])->id;
        $act = app(CreateActivityAction::class)->execute(['process_id' => $proc, 'name' => 'Audit', 'code' => 'ACT-1']);
        $adminId = app(CreateUserAction::class)->execute('Other Admin', 'admin@other.test', 'password', (int) Role::query()->where('slug', 'admin')->value('id'), [])->id;
        ActivitySchedule::create([
            'activity_id' => $act->id, 'frequency' => ScheduleFrequency::Monthly, 'next_due_on' => '2026-02-28',
            'reminder_lead_days' => 3, 'is_active' => true, 'created_by' => $adminId,
        ]);

        return app(CreateUserAction::class)->execute('Member B', 'b@other.test', 'password', (int) Role::query()->where('slug', 'contributor')->value('id'), [$dept])->id;
    });

    SendActivityRemindersJob::dispatchSync();

    // Each member is reminded exactly once, in their own schema — no cross-tenant leak.
    expect(notificationTypes($this->tenant, (int) $memberA->id))->toBe(['activity_due_soon']);
    expect(notificationTypes($other, $memberBId))->toBe(['activity_due_soon']);
});
