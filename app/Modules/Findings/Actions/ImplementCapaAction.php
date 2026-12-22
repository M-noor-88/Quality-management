<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Exceptions\CorrectiveActionWorkflowError;
use App\Modules\Findings\Exceptions\IllegalFindingTransition;
use App\Modules\Findings\Models\CorrectiveAction;
use Illuminate\Support\Facades\DB;

/**
 * Marks a CAPA as implemented and, once EVERY corrective action on the finding is implemented, moves
 * the finding to `pending_verification` — ready for the single approver. Guards both the CAPA's own
 * status (only an open/in_progress CAPA can be implemented — no silently re-implementing a verified
 * one) and the finding's status (in_progress or reopened), server-side (R-4).
 */
final class ImplementCapaAction
{
    public function execute(CorrectiveAction $capa): CorrectiveAction
    {
        if (! in_array($capa->status, [ActionStatus::Open, ActionStatus::InProgress], true)) {
            throw CorrectiveActionWorkflowError::notWorkable();
        }

        $finding = $capa->finding;

        if (! in_array($finding->status, [FindingStatus::InProgress, FindingStatus::Reopened], true)) {
            throw IllegalFindingTransition::make($finding->status, FindingStatus::PendingVerification);
        }

        return DB::transaction(function () use ($capa, $finding): CorrectiveAction {
            $capa->update(['status' => ActionStatus::Implemented, 'implemented_at' => now()]);

            // The finding is ready for verification only when no corrective action is still outstanding.
            $stillOutstanding = $finding->correctiveActions()
                ->whereIn('status', [ActionStatus::Open, ActionStatus::InProgress])
                ->exists();

            if (! $stillOutstanding) {
                $finding->update(['status' => FindingStatus::PendingVerification]);
            }

            return $capa->refresh();
        });
    }
}
