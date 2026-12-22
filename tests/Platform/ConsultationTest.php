<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Findings\Actions\CreateFindingAction;
use App\Modules\Findings\Models\ConsultationNote;
use App\Modules\Findings\Models\Finding;
use App\Modules\Findings\Models\FindingComment;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Tenancy\Actions\AssignConsultantAction;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Support\FindingsBuilder;

/*
| Sprint 17 — consultant consultation from the central Console (Anchor Scenario 8). A consultant
| enters an assigned client read-only (audited), comments on findings (notifying the owner) and
| leaves org notes — all written into the tenant schema via `$tenant->run(...)`. Every action
| re-checks assignment scope before entering the schema (R2); nothing crosses tenants (AC-5).
*/

/**
 * Seed one manager-owned open finding in the given tenant. Returns [ownerId, findingId].
 *
 * @return array{0: int, 1: int}
 */
function seedConsultationFinding(Tenant $tenant): array
{
    return $tenant->run(function (): array {
        $roleId = (int) Role::query()->where('slug', 'manager')->value('id');
        $scope = FindingsBuilder::scope();
        $owner = app(CreateUserAction::class)->execute('Owner', 'owner@acme.test', 'password', $roleId, [$scope['dept']]);
        $finding = app(CreateFindingAction::class)->execute([
            'title' => 'Calibration NC',
            'severity' => 'major',
            'management_system_id' => $scope['ms'],
            'department_id' => $scope['dept'],
            'owner_id' => $owner->id,
        ], $owner);

        return [$owner->id, $finding->id];
    });
}

it('audits opening a consultation and lets an assigned consultant comment (notifying the owner)', function () {
    $consultant = $this->consultant(['name' => 'Sarah', 'email' => 'sarah@qms.test']);
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    [, $findingId] = seedConsultationFinding($tenant);
    app(AssignConsultantAction::class)->execute($consultant, $tenant);

    // Opening the client workspace is audited (R3.1).
    $this->actingAsPlatform($consultant)
        ->get("http://localhost/consultation/{$tenant->slug}")
        ->assertOk();

    expect(DB::table('platform_audit_logs')
        ->where('action', 'opened_consultation')
        ->where('tenant_id', $tenant->id)
        ->where('platform_user_id', $consultant->id)
        ->exists())->toBeTrue();

    // The consultant comments on a finding.
    $this->actingAsPlatform($consultant)
        ->post("http://localhost/consultation/{$tenant->slug}/findings/{$findingId}/comments", [
            'body' => 'Deepen the root cause (5 Whys).',
        ])
        ->assertRedirect();

    $comment = $tenant->run(fn () => FindingComment::query()->first());
    expect($comment)->not->toBeNull();
    expect($comment->author_kind->value)->toBe('consultant');
    expect($comment->author_name)->toBe('Sarah');           // cached cross-schema author name
    expect($comment->finding_id)->toBe($findingId);

    // The finding owner is notified of the comment (in-app, in the tenant schema). Filter by type —
    // raising the finding already produced its own assignment notification (Sprint 12).
    expect($tenant->run(fn (): int => DB::table('notifications')
        ->where('data->type', 'finding_comment')
        ->count()))->toBe(1);
});

it('lets an assigned consultant leave an org-level note', function () {
    $consultant = $this->consultant(['name' => 'Sarah']);
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    seedConsultationFinding($tenant);
    app(AssignConsultantAction::class)->execute($consultant, $tenant);

    $this->actingAsPlatform($consultant)
        ->post("http://localhost/consultation/{$tenant->slug}/notes", [
            'title' => 'Management review cadence',
            'body' => 'Hold the review quarterly, minuted.',
        ])
        ->assertRedirect();

    $note = $tenant->run(fn () => ConsultationNote::query()->first());
    expect($note)->not->toBeNull();
    expect($note->author_name)->toBe('Sarah');
    expect($note->status->value)->toBe('open');
});

it('forbids a consultant from acting on an unassigned org and never enters its schema (R2)', function () {
    $consultant = $this->consultant();
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    [, $findingId] = seedConsultationFinding($tenant);
    // Deliberately NOT assigned.

    $this->actingAsPlatform($consultant)
        ->get("http://localhost/consultation/{$tenant->slug}")
        ->assertForbidden();

    $this->actingAsPlatform($consultant)
        ->post("http://localhost/consultation/{$tenant->slug}/findings/{$findingId}/comments", ['body' => 'x'])
        ->assertForbidden();

    $this->actingAsPlatform($consultant)
        ->post("http://localhost/consultation/{$tenant->slug}/notes", ['title' => 'T', 'body' => 'B'])
        ->assertForbidden();

    // Nothing was written into the tenant schema.
    expect($tenant->run(fn (): int => DB::table('finding_comments')->count()))->toBe(0);
    expect($tenant->run(fn (): int => DB::table('consultation_notes')->count()))->toBe(0);
});

it('lets a super admin consult any org without an explicit assignment', function () {
    $superAdmin = $this->superAdmin();
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    seedConsultationFinding($tenant);

    $this->actingAsPlatform($superAdmin)
        ->get("http://localhost/consultation/{$tenant->slug}")
        ->assertOk();
});

it('carries the whole-org executive overview on the consultation workspace', function () {
    $consultant = $this->consultant();
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    seedConsultationFinding($tenant); // one open finding
    app(AssignConsultantAction::class)->execute($consultant, $tenant);

    $this->actingAsPlatform($consultant)
        ->get("http://localhost/consultation/{$tenant->slug}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Consultation/Show')
            ->where('overview.kpis.openFindings', 1)
            // The whole-org view is the only surface that still carries these — the tenant home
            // stopped computing them, so their coverage lives here now.
            ->where('overview.trend.type', 'line')
            ->count('overview.trend.categories', 6)
            ->count('overview.trend.series', 2)
            ->where('overview.trend.series.0.name', 'Opened')
            ->where('overview.trend.series.1.name', 'Closed')
            ->where('overview.byStandard.type', 'bar')
            ->has('overview.feed'));
});

it('lets an assigned consultant browse the org data records read-only, and forbids an unassigned one (R2)', function () {
    $consultant = $this->consultant();
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $activityId = $tenant->run(function (): int {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;

        return app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1',
        ])->id;
    });

    app(AssignConsultantAction::class)->execute($consultant, $tenant);

    $this->actingAsPlatform($consultant)
        ->get("http://localhost/consultation/{$tenant->slug}/records")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Consultation/Records')
            ->where('selectedActivityId', $activityId)
            ->has('filterOptions.statuses'));

    // R2: an unassigned consultant is forbidden and never enters the schema.
    $other = $this->consultant(['email' => 'other@qms.test']);
    $this->actingAsPlatform($other)
        ->get("http://localhost/consultation/{$tenant->slug}/records")
        ->assertForbidden();
});

it('keeps consultation comments isolated to their tenant (AC-5)', function () {
    $consultant = $this->consultant(['name' => 'Sarah']);
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    [, $findingId] = seedConsultationFinding($tenant);
    app(AssignConsultantAction::class)->execute($consultant, $tenant);

    $this->actingAsPlatform($consultant)
        ->post("http://localhost/consultation/{$tenant->slug}/findings/{$findingId}/comments", ['body' => 'In Acme only.'])
        ->assertRedirect();

    $other = $this->provision('Other Co', 'other');

    expect($other->run(fn (): int => DB::table('finding_comments')->count()))->toBe(0);
    expect($tenant->run(fn (): int => DB::table('finding_comments')->count()))->toBe(1);
});

it('does not let a consultant edit a finding through the tenant app (R2)', function () {
    $consultant = $this->consultant();
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    [, $findingId] = seedConsultationFinding($tenant);
    app(AssignConsultantAction::class)->execute($consultant, $tenant);

    // A platform user has no `web` session on the tenant — the edit route bounces to login, never acts.
    $this->actingAsPlatform($consultant)
        ->post("http://acme.localhost/findings/{$findingId}/approve")
        ->assertRedirect();

    $status = $tenant->run(fn () => Finding::query()->find($findingId)?->status->value);
    expect($status)->toBe('open');
});
