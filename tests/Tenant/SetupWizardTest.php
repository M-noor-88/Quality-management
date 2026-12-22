<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Models\User;
use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Services\DashboardLayoutManager;
use App\Modules\Analytics\Services\DashboardResolver;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use App\Modules\SetupWizard\Models\Settings;
use App\Modules\SetupWizard\Notifications\OrgUserInvitation;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\AnalyticsBuilder;

/*
| Sprint 13 — Setup Wizard orchestration + activation: resume, the review summary, warnings that
| never block (R9/D5), activation that invites the team and flips activated_at, AC-1 end-to-end,
| RBAC (R-4) and tenant isolation (AC-5).
*/

/** Build a minimal management-system → process → activity slice; returns the department id. */
function seedStructureSlice(bool $withFields = false): array
{
    $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Quality', 'standard_code' => 'ISO 9001:2015']);
    $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality Management', 'code' => 'QM-02']);
    $process = app(CreateProcessAction::class)->execute([
        'management_system_id' => $ms->id, 'department_id' => $dept->id, 'name' => 'Internal Audit', 'code' => 'PRC-1',
    ]);
    $activity = app(CreateActivityAction::class)->execute(['process_id' => $process->id, 'name' => 'Conduct Audit', 'code' => 'ACT-1']);

    if ($withFields) {
        app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Closed', 'type' => FieldType::Number]);
    }

    return ['departmentId' => $dept->id, 'activityId' => $activity->id];
}

it('resumes on the saved step', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/setup/step', ['step' => 5])
        ->assertRedirect();

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/setup')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Setup/Wizard')->where('currentStep', 5));
});

it('surfaces the review summary and validation warnings', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => seedStructureSlice(withFields: false));

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/setup')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('summary.managementSystems', 1)
            ->where('summary.activities', 1)
            ->where('summary.fields', 0)
            // The lone activity has no fields, no users in its department, and isn't charted.
            ->count('warnings', 3)
            ->where('warnings.0.code', 'activity_without_fields')
        );
});

it('warnings never block activation', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => seedStructureSlice(withFields: false));

    // The system is intentionally incomplete (warnings present) — activation must still go through.
    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/setup/activate')
        ->assertRedirect();

    expect($this->tenant->run(fn () => Settings::singleton()->activated_at))->not->toBeNull();
});

it('activates the system: stamps activated_at, completes setup, and invites the team', function () {
    Notification::fake();

    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $contributor = $this->makeUser('contributor', email: 'contrib@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/setup/activate')
        ->assertRedirect();

    $settings = $this->tenant->run(fn () => Settings::singleton());
    expect($settings->activated_at)->not->toBeNull();
    expect($settings->setup_completed)->toBeTrue();

    // The rest of the team is invited; the admin running the wizard is not.
    Notification::assertSentTo($contributor, OrgUserInvitation::class);
    Notification::assertNotSentTo($admin, OrgUserInvitation::class);
    Notification::assertSentTimes(OrgUserInvitation::class, 1);

    // The activation is audited (R14).
    $logged = $this->tenant->run(
        fn () => DB::table('activity_log')->where('description', 'System activated')->exists()
    );
    expect($logged)->toBeTrue();
});

it('does not re-invite when activated twice (idempotent)', function () {
    Notification::fake();

    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->makeUser('contributor', email: 'contrib@acme.test');

    $this->actingAsTenant($admin)->post('http://acme.localhost/setup/activate')->assertRedirect();
    $this->actingAsTenant($admin)->post('http://acme.localhost/setup/activate')->assertRedirect();

    Notification::assertSentTimes(OrgUserInvitation::class, 1);
});

it('builds a complete system end to end through the wizard and activates (AC-1)', function () {
    Notification::fake();

    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    // System → Process → Activity → 3 fields → formula → chart → dashboard.
    $built = $this->tenant->run(function () use ($admin): array {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Quality', 'standard_code' => 'ISO 9001:2015']);
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality Management', 'code' => 'QM-02']);
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms->id, 'department_id' => $dept->id, 'name' => 'Internal Audit', 'code' => 'PRC-1',
        ]);
        $activity = app(CreateActivityAction::class)->execute(['process_id' => $process->id, 'name' => 'Conduct Audit', 'code' => 'ACT-1']);

        app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Closed', 'type' => FieldType::Number]);
        app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Total', 'type' => FieldType::Number]);
        app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Notes', 'type' => FieldType::Text]);

        $calc = app(CreateCalculatedFieldAction::class)->execute($activity, [
            'name' => 'Closure rate', 'expression' => '(closed / total) * 100', 'output_type' => 'percentage',
        ]);

        $widget = AnalyticsBuilder::widget([
            'name' => 'Closure rate', 'created_by' => $admin->id, 'source_calculated_field_id' => $calc->id,
        ]);

        $dashboard = app(DashboardResolver::class)->resolve(ScopeType::Company, null);
        app(DashboardLayoutManager::class)->addWidget($dashboard, $widget);

        return ['departmentId' => $dept->id];
    });

    // A team member in the activity's department → the system has no gaps.
    $contributor = $this->makeUser('contributor', [$built['departmentId']], 'contrib@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/setup')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('summary.managementSystems', 1)
            ->where('summary.processes', 1)
            ->where('summary.activities', 1)
            ->where('summary.fields', 3)
            ->where('summary.calculatedFields', 1)
            ->where('summary.widgets', 1)
            ->count('warnings', 0)
        );

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/setup/activate')
        ->assertRedirect();

    expect($this->tenant->run(fn () => Settings::singleton()->activated_at))->not->toBeNull();
    Notification::assertSentTo($contributor, OrgUserInvitation::class);
});

it('adds a team member from inside the wizard', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $departmentId = $this->tenant->run(
        fn () => app(CreateDepartmentAction::class)->execute(['name' => 'Production', 'code' => 'PR-03'])->id
    );

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/setup/users', [
            'name' => 'Mona Ahmed',
            'email' => 'mona@acme.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => $this->roleId('contributor'),
            'department_ids' => [$departmentId],
        ])
        ->assertRedirect();

    expect($this->tenant->run(
        fn () => User::query()->where('email', 'mona@acme.test')->exists()
    ))->toBeTrue();
});

it('forbids non-admins from activating', function () {
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->post('http://acme.localhost/setup/activate')
        ->assertForbidden();

    expect($this->tenant->run(fn () => Settings::singleton()->activated_at))->toBeNull();
});

it('isolates activation to one tenant (AC-5)', function () {
    Notification::fake();

    $globex = $this->provision('Globex Corp', 'globex');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/setup/activate')
        ->assertRedirect();

    expect($this->tenant->run(fn () => Settings::singleton()->activated_at))->not->toBeNull();
    expect($globex->run(fn () => Settings::singleton()->activated_at))->toBeNull();
});
