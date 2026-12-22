<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Exceptions\IllegalFindingTransition;
use App\Modules\Findings\Models\Finding;
use Illuminate\Support\Facades\DB;

/**
 * Reopens a closed finding (closed → reopened), clearing the closer so the loop can run again. Legal
 * only from `closed`. Gated to Manager/Admin (the `close` permission) like Approve & Close. Reopening
 * re-opens the corrective actions for re-work — implemented/verified CAPAs revert to in_progress and
 * their implementation/verification stamps are cleared, so a reopened finding never carries a stale
 * "verified" CAPA.
 */
final class ReopenFindingAction
{
    public function execute(Finding $finding): Finding
    {
        if (! $finding->status->canTransitionTo(FindingStatus::Reopened)) {
            throw IllegalFindingTransition::make($finding->status, FindingStatus::Reopened);
        }

        return DB::transaction(function () use ($finding): Finding {
            $finding->correctiveActions()
                ->whereIn('status', [ActionStatus::Implemented, ActionStatus::Verified])
                ->update([
                    'status' => ActionStatus::InProgress,
                    'implemented_at' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

            $finding->update([
                'status' => FindingStatus::Reopened,
                'closed_by' => null,
                'closed_at' => null,
            ]);

            return $finding->refresh();
        });
    }
}
