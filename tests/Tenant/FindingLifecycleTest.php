<?php

declare(strict_types=1);

use App\Modules\Findings\Actions\ApproveAndCloseAction;
use App\Modules\Findings\Actions\CreateCorrectiveActionAction;
use App\Modules\Findings\Actions\ImplementCapaAction;
use App\Modules\Findings\Actions\ReopenFindingAction;
use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Exceptions\CorrectiveActionWorkflowError;
use App\Modules\Findings\Exceptions\EvidenceRequiredToClose;
use App\Modules\Findings\Exceptions\IllegalFindingTransition;
use Illuminate\Support\Carbon;
use Tests\Support\FindingsBuilder;

/*
| The finding state machine (Sprint 11): the ISO closed loop with a single approver (D4), SLA due
| dates, evidence-to-close (R17), and legal-transitions-only enforcement.
*/

it('runs the closed loop with a single approver', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    [$status, $closedBy, $capaStatus, $verifiedBy] = $this->tenant->run(function () use ($admin): array {
        $finding = FindingsBuilder::open($admin);
        expect($finding->status)->toBe(FindingStatus::Open);
        expect($finding->due_date)->not->toBeNull();

        $capa = app(CreateCorrectiveActionAction::class)->execute($finding, ['owner_id' => $admin->id, 'action_plan' => 'Fix it'], $admin);
        expect($finding->refresh()->status)->toBe(FindingStatus::InProgress);

        app(ImplementCapaAction::class)->execute($capa);
        expect($finding->refresh()->status)->toBe(FindingStatus::PendingVerification);
        expect($capa->refresh()->status)->toBe(ActionStatus::Implemented);

        FindingsBuilder::attachEvidence($finding->id, $admin->id);
        app(ApproveAndCloseAction::class)->execute($finding->refresh(), $admin);

        $finding->refresh();
        $capa->refresh();

        return [$finding->status, $finding->closed_by, $capa->status, $capa->verified_by];
    });

    expect($status)->toBe(FindingStatus::Closed);
    expect($closedBy)->toBe($admin->id);
    expect($capaStatus)->toBe(ActionStatus::Verified);
    // Single approver (D4): the same person verifies the CAPA and closes the finding.
    expect($verifiedBy)->toBe($admin->id);
});

it('derives the SLA due date from severity (minor = 60 days)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $days = $this->tenant->run(function () use ($admin): int {
        $finding = FindingsBuilder::open($admin, ['severity' => 'minor']);

        return (int) Carbon::today()->diffInDays($finding->due_date);
    });

    expect($days)->toBe(60);
});

it('rejects closing before pending verification (illegal transition)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $finding = FindingsBuilder::open($admin);
        FindingsBuilder::attachEvidence($finding->id, $admin->id);
        app(ApproveAndCloseAction::class)->execute($finding, $admin);
    });
})->throws(IllegalFindingTransition::class);

it('requires evidence to close (R17)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $finding = FindingsBuilder::pending($admin, withEvidence: false);
        app(ApproveAndCloseAction::class)->execute($finding, $admin);
    });
})->throws(EvidenceRequiredToClose::class);

it('reopens a closed finding and can re-close it', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $final = $this->tenant->run(function () use ($admin): FindingStatus {
        $finding = FindingsBuilder::pending($admin, withEvidence: true);
        $capa = $finding->correctiveActions()->firstOrFail();
        app(ApproveAndCloseAction::class)->execute($finding->refresh(), $admin);

        app(ReopenFindingAction::class)->execute($finding->refresh());
        $finding->refresh();
        expect($finding->status)->toBe(FindingStatus::Reopened);
        expect($finding->closed_by)->toBeNull();

        // Reopening re-opens the CAPA for re-work — its verification is cleared (no stale "verified").
        expect($capa->refresh()->status)->toBe(ActionStatus::InProgress);
        expect($capa->refresh()->verified_by)->toBeNull();

        // Re-implement → pending → close again.
        app(ImplementCapaAction::class)->execute($capa->refresh());
        app(ApproveAndCloseAction::class)->execute($finding->refresh(), $admin);

        return $finding->refresh()->status;
    });

    expect($final)->toBe(FindingStatus::Closed);
});

it('reaches pending verification only when every corrective action is implemented', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    [$afterFirst, $afterSecond] = $this->tenant->run(function () use ($admin): array {
        $finding = FindingsBuilder::open($admin);
        $capa1 = app(CreateCorrectiveActionAction::class)->execute($finding, ['owner_id' => $admin->id], $admin);
        $capa2 = app(CreateCorrectiveActionAction::class)->execute($finding->refresh(), ['owner_id' => $admin->id], $admin);

        app(ImplementCapaAction::class)->execute($capa1);
        $afterFirst = $finding->refresh()->status; // still in_progress — capa2 outstanding

        app(ImplementCapaAction::class)->execute($capa2);
        $afterSecond = $finding->refresh()->status; // now pending

        return [$afterFirst, $afterSecond];
    });

    expect($afterFirst)->toBe(FindingStatus::InProgress);
    expect($afterSecond)->toBe(FindingStatus::PendingVerification);
});

it('rejects re-implementing an already-implemented corrective action', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $finding = FindingsBuilder::open($admin);
        $capa = app(CreateCorrectiveActionAction::class)->execute($finding, ['owner_id' => $admin->id], $admin);
        app(ImplementCapaAction::class)->execute($capa);
        app(ImplementCapaAction::class)->execute($capa->refresh());
    });
})->throws(CorrectiveActionWorkflowError::class);
