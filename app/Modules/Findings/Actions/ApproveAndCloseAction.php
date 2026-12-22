<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Events\FindingClosed;
use App\Modules\Findings\Exceptions\EvidenceRequiredToClose;
use App\Modules\Findings\Exceptions\IllegalFindingTransition;
use App\Modules\Findings\Models\Finding;
use Illuminate\Support\Facades\DB;

/**
 * The single-approver close (D4): one Manager/Admin verifies the implemented CAPA(s) and closes the
 * finding in one step — no approval chain. Legal only from `pending_verification`, and only if the
 * finding (or a CAPA) has at least one live evidence file (R17). The route/policy guarantees the
 * actor holds `close` in the finding's department, so an Auditor can never reach here (R16).
 */
final class ApproveAndCloseAction
{
    public function execute(Finding $finding, User $approver): Finding
    {
        if (! $finding->status->canTransitionTo(FindingStatus::Closed)) {
            throw IllegalFindingTransition::make($finding->status, FindingStatus::Closed);
        }

        // Defence in depth: a finding can't close while any corrective action is still outstanding
        // (the implement step only reaches pending_verification once all are implemented).
        if ($finding->correctiveActions()->whereIn('status', [ActionStatus::Open, ActionStatus::InProgress])->exists()) {
            throw IllegalFindingTransition::make($finding->status, FindingStatus::Closed);
        }

        if (! $this->hasEvidence($finding)) {
            throw EvidenceRequiredToClose::make();
        }

        $finding = DB::transaction(function () use ($finding, $approver): Finding {
            $finding->correctiveActions()
                ->where('status', ActionStatus::Implemented)
                ->update([
                    'status' => ActionStatus::Verified,
                    'verified_by' => $approver->id,
                    'verified_at' => now(),
                ]);

            $finding->update([
                'status' => FindingStatus::Closed,
                'closed_by' => $approver->id,
                'closed_at' => now(),
            ]);

            return $finding->refresh();
        });

        // The owner is told the loop is closed (Notifications module listens — Sprint 12).
        event(new FindingClosed($finding, $approver));

        return $finding;
    }

    /** At least one non-archived evidence file on the finding or any of its corrective actions (R17). */
    private function hasEvidence(Finding $finding): bool
    {
        $capaIds = $finding->correctiveActions()->pluck('id')->all();

        return EvidenceFile::query()
            ->whereNull('archived_at')
            ->where(function ($query) use ($finding, $capaIds): void {
                $query->where('finding_id', $finding->id);
                if ($capaIds !== []) {
                    $query->orWhereIn('corrective_action_id', $capaIds);
                }
            })
            ->exists();
    }
}
