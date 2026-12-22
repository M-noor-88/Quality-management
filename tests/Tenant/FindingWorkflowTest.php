<?php

declare(strict_types=1);

use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Findings\Actions\ApproveAndCloseAction;
use App\Modules\Findings\Actions\CreateCorrectiveActionAction;
use App\Modules\Findings\Actions\ImplementCapaAction;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Models\Finding;
use Tests\Support\FindingsBuilder;

/*
| The finding workflow over HTTP: the goal scenario (Auditor raises → Manager approves & closes,
| single approver), R16 (Auditor can never close), R17 (no close without evidence), department-scoped
| raising, and the evidence-attach endpoint. All gates are server-side (R-4).
*/

it('lets an auditor raise and a manager approve & close (single approver, R16)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $scope = $this->tenant->run(fn (): array => FindingsBuilder::scope());
    $auditor = $this->makeUser('auditor', [$scope['dept']], 'auditor@acme.test');
    $manager = $this->makeUser('manager', [$scope['dept']], 'manager@acme.test');

    // Auditor raises a Major finding.
    $this->actingAsTenant($auditor)
        ->post('http://acme.localhost/findings', [
            'title' => 'Major NC',
            'severity' => 'major',
            'management_system_id' => $scope['ms'],
            'department_id' => $scope['dept'],
            'owner_id' => $auditor->id,
        ])
        ->assertRedirect()->assertSessionHasNoErrors();

    $findingId = (int) $this->tenant->run(fn () => Finding::query()->where('title', 'Major NC')->value('id'));

    // Move it to pending verification + attach evidence (the auditor does the work).
    $this->tenant->run(function () use ($findingId, $auditor): void {
        $finding = Finding::query()->findOrFail($findingId);
        $capa = app(CreateCorrectiveActionAction::class)->execute($finding, ['owner_id' => $auditor->id], $auditor);
        app(ImplementCapaAction::class)->execute($capa);
        FindingsBuilder::attachEvidence($findingId, $auditor->id);
    });

    // R16: an Auditor cannot close — no `close` permission.
    $this->actingAsTenant($auditor)
        ->post("http://acme.localhost/findings/{$findingId}/approve")
        ->assertForbidden();

    // The Manager closes it (single approver).
    $this->actingAsTenant($manager)
        ->post("http://acme.localhost/findings/{$findingId}/approve")
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->tenant->run(function () use ($findingId, $manager): void {
        $finding = Finding::query()->with('correctiveActions')->findOrFail($findingId);
        expect($finding->status)->toBe(FindingStatus::Closed);
        expect($finding->closed_by)->toBe($manager->id);
        expect($finding->correctiveActions->first()->verified_by)->toBe($manager->id);
    });
});

it('blocks closing without evidence over HTTP (R17)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$findingId, $deptId] = $this->tenant->run(function () use ($admin): array {
        $finding = FindingsBuilder::pending($admin, withEvidence: false);

        return [$finding->id, $finding->department_id];
    });
    $manager = $this->makeUser('manager', [$deptId], 'manager@acme.test');

    $this->actingAsTenant($manager)
        ->post("http://acme.localhost/findings/{$findingId}/approve")
        ->assertSessionHasErrors('workflow');

    expect($this->tenant->run(fn () => Finding::query()->findOrFail($findingId)->status))
        ->toBe(FindingStatus::PendingVerification);
});

it('forbids raising a finding in a department you are not in', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $scope = $this->tenant->run(fn (): array => FindingsBuilder::scope());
    $contributor = $this->makeUser('contributor', [], 'contributor@acme.test'); // has `add`, but not in the dept

    $this->actingAsTenant($contributor)
        ->post('http://acme.localhost/findings', [
            'title' => 'Sneaky',
            'severity' => 'major',
            'management_system_id' => $scope['ms'],
            'department_id' => $scope['dept'],
            'owner_id' => $admin->id,
        ])
        ->assertForbidden();

    expect($this->tenant->run(fn (): int => Finding::query()->count()))->toBe(0);
});

it('attaches an uploaded evidence file to a finding', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$findingId, $evidenceId] = $this->tenant->run(function () use ($admin): array {
        $finding = FindingsBuilder::open($admin);
        $orphan = EvidenceFile::query()->create([
            'storage_path' => 'tenants/acme/evidence/orphan.pdf',
            'original_name' => 'orphan.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10,
            'uploaded_by' => $admin->id,
        ]);

        return [$finding->id, $orphan->id];
    });

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/findings/{$findingId}/evidence", ['evidence_id' => $evidenceId])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($this->tenant->run(fn () => EvidenceFile::query()->findOrFail($evidenceId)->finding_id))->toBe($findingId);
});

it('rejects attaching evidence to a closed finding (server enforces the capability)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$findingId, $evidenceId] = $this->tenant->run(function () use ($admin): array {
        $finding = FindingsBuilder::pending($admin, withEvidence: true);
        app(ApproveAndCloseAction::class)->execute($finding->refresh(), $admin);
        $orphan = EvidenceFile::query()->create([
            'storage_path' => 'tenants/acme/evidence/late.pdf',
            'original_name' => 'late.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10,
            'uploaded_by' => $admin->id,
        ]);

        return [$finding->id, $orphan->id];
    });

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/findings/{$findingId}/evidence", ['evidence_id' => $evidenceId])
        ->assertStatus(422);
});

it('rejects adding a corrective action to a closed finding', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $findingId = (int) $this->tenant->run(function () use ($admin): int {
        $finding = FindingsBuilder::pending($admin, withEvidence: true);
        app(ApproveAndCloseAction::class)->execute($finding->refresh(), $admin);

        return $finding->id;
    });

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/findings/{$findingId}/corrective-actions", ['owner_id' => $admin->id])
        ->assertSessionHasErrors('workflow');
});
