<?php

declare(strict_types=1);

namespace App\Modules\Findings\Support;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\RbacGate;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Evidence\Support\EvidenceData;
use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Models\CorrectiveAction;
use App\Modules\Findings\Models\Finding;
use App\Modules\Findings\Models\FindingComment;
use Illuminate\Support\Collection;

/**
 * Serializes findings into the camelCased shapes the index (table + KPIs) and the detail page
 * (timeline + evidence + workflow capabilities) consume. Capabilities are computed server-side from
 * RBAC + the current status, so the UI only ever mirrors what the policies already enforce (R-4).
 */
final class FindingData
{
    /**
     * Index payload: scoped rows + derived KPI counts (overdue is computed, never stored).
     *
     * @param  Collection<int, Finding>  $findings
     * @return array<string, mixed>
     */
    public static function forIndex(Collection $findings): array
    {
        return [
            'findings' => $findings->map(self::row(...))->values()->all(),
            'kpis' => [
                'total' => $findings->count(),
                'open' => $findings->reject(fn (Finding $f): bool => $f->status->isClosed())->count(),
                'overdue' => $findings->filter(fn (Finding $f): bool => $f->isOverdue())->count(),
                'closed' => $findings->filter(fn (Finding $f): bool => $f->status->isClosed())->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(Finding $finding): array
    {
        return [
            'id' => $finding->id,
            'title' => $finding->title,
            'severity' => $finding->severity->value,
            'status' => $finding->status->value,
            'managementSystem' => $finding->managementSystem?->name,
            'department' => $finding->department?->name,
            'owner' => $finding->owner?->name,
            'dueDate' => $finding->due_date?->toDateString(),
            'isOverdue' => $finding->isOverdue(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Finding $finding, User $user): array
    {
        $finding->loadMissing([
            'managementSystem', 'department', 'owner', 'raisedBy', 'closedBy',
            'correctiveActions.owner', 'correctiveActions.verifiedBy', 'correctiveActions.evidence',
            'evidence', 'comments',
        ]);

        return [
            ...self::row($finding),
            'clauseRef' => $finding->clause_ref,
            'description' => $finding->description,
            'raisedBy' => $finding->raisedBy?->name,
            'closedBy' => $finding->closedBy?->name,
            'closedAt' => $finding->closed_at?->toIso8601String(),
            'createdAt' => $finding->created_at?->toIso8601String(),
            'correctiveActions' => $finding->correctiveActions->map(self::capa(...))->all(),
            'evidence' => $finding->evidence->map(static fn (EvidenceFile $e): array => EvidenceData::one($e))->all(),
            'comments' => self::comments($finding),
            'capabilities' => self::capabilities($finding, $user),
            'timeline' => self::timeline($finding),
        ];
    }

    /**
     * The finding's discussion thread (org users ↔ consultant), oldest first. Reused by the tenant
     * detail page and the central consultation workspace.
     *
     * @return list<array<string, mixed>>
     */
    public static function comments(Finding $finding): array
    {
        return $finding->comments->map(static fn (FindingComment $c): array => [
            'id' => $c->id,
            'authorName' => $c->author_name,
            'authorKind' => $c->author_kind->value,
            'body' => $c->body,
            'createdAt' => $c->created_at?->toIso8601String(),
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function capa(CorrectiveAction $capa): array
    {
        return [
            'id' => $capa->id,
            'rootCause' => $capa->root_cause,
            'actionPlan' => $capa->action_plan,
            'owner' => $capa->owner?->name,
            'status' => $capa->status->value,
            'targetDate' => $capa->target_date?->toDateString(),
            'implementedAt' => $capa->implemented_at?->toIso8601String(),
            'verifiedBy' => $capa->verifiedBy?->name,
            'verifiedAt' => $capa->verified_at?->toIso8601String(),
            'evidence' => $capa->evidence->map(static fn (EvidenceFile $e): array => EvidenceData::one($e))->all(),
        ];
    }

    /**
     * Which workflow actions the user may take now (role + department + current status).
     *
     * @return array<string, bool>
     */
    private static function capabilities(Finding $finding, User $user): array
    {
        $gate = app(RbacGate::class);
        $dept = $finding->department_id;
        $canEdit = $gate->allows($user, 'edit', $dept);
        $canClose = $gate->allows($user, 'close', $dept);
        $canUpload = $gate->allows($user, 'upload_evidence', $dept);
        $status = $finding->status;

        $hasUnimplemented = $finding->correctiveActions->contains(
            static fn (CorrectiveAction $c): bool => in_array($c->status, [ActionStatus::Open, ActionStatus::InProgress], true),
        );

        return [
            'addCorrectiveAction' => $canEdit && in_array($status, [FindingStatus::Open, FindingStatus::InProgress, FindingStatus::Reopened], true),
            'implement' => $canEdit && in_array($status, [FindingStatus::InProgress, FindingStatus::Reopened], true) && $hasUnimplemented,
            'approveClose' => $canClose && $status === FindingStatus::PendingVerification,
            'reopen' => $canClose && $status === FindingStatus::Closed,
            'attachEvidence' => $canEdit && $canUpload && ! $status->isClosed(),
            // Replying on the thread is a write — `edit` in the finding's department (R-4). Auditors,
            // Managers and Admins can reply to the consultant; Viewers/Contributors only read.
            'comment' => $canEdit,
        ];
    }

    /**
     * A chronological event list derived from the finding + its CAPAs (no separate event table).
     *
     * @return list<array<string, mixed>>
     */
    private static function timeline(Finding $finding): array
    {
        $events = [[
            'label' => 'Raised',
            'at' => $finding->created_at?->toIso8601String(),
            'by' => $finding->raisedBy?->name,
        ]];

        foreach ($finding->correctiveActions as $capa) {
            $events[] = ['label' => 'Corrective action added', 'at' => $capa->created_at?->toIso8601String(), 'by' => $capa->owner?->name];
            if ($capa->implemented_at !== null) {
                $events[] = ['label' => 'Implemented', 'at' => $capa->implemented_at->toIso8601String(), 'by' => $capa->owner?->name];
            }
            if ($capa->verified_at !== null) {
                $events[] = ['label' => 'Verified', 'at' => $capa->verified_at->toIso8601String(), 'by' => $capa->verifiedBy?->name];
            }
        }

        if ($finding->closed_at !== null) {
            $events[] = ['label' => 'Closed', 'at' => $finding->closed_at->toIso8601String(), 'by' => $finding->closedBy?->name];
        }

        usort($events, static fn (array $a, array $b): int => strcmp((string) $a['at'], (string) $b['at']));

        return $events;
    }
}
