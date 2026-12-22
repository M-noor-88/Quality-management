<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Enums\ActionStatus;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Events\CorrectiveActionAssigned;
use App\Modules\Findings\Exceptions\CorrectiveActionWorkflowError;
use App\Modules\Findings\Models\CorrectiveAction;
use App\Modules\Findings\Models\Finding;
use Illuminate\Support\Facades\DB;

/**
 * Adds a corrective action (CAPA) to a finding. Allowed while the finding is open/in_progress/
 * reopened; raising the first CAPA moves an `open` or `reopened` finding to `in_progress`. Rejected
 * once the finding is pending verification or closed (illegal transition). Assigning the CAPA
 * generates a task + an in-app notification for its owner (Sprint 12), dispatched post-commit.
 */
final class CreateCorrectiveActionAction
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(Finding $finding, array $input, User $actor): CorrectiveAction
    {
        $workable = [FindingStatus::Open, FindingStatus::InProgress, FindingStatus::Reopened];
        if (! in_array($finding->status, $workable, true)) {
            throw CorrectiveActionWorkflowError::cannotAdd($finding->status);
        }

        $capa = DB::transaction(function () use ($finding, $input): CorrectiveAction {
            $capa = $finding->correctiveActions()->create([
                'root_cause' => $input['root_cause'] ?? null,
                'action_plan' => $input['action_plan'] ?? null,
                'owner_id' => $input['owner_id'],
                'target_date' => $input['target_date'] ?? null,
                'status' => ActionStatus::Open,
            ]);

            if (in_array($finding->status, [FindingStatus::Open, FindingStatus::Reopened], true)) {
                $finding->update(['status' => FindingStatus::InProgress]);
            }

            return $capa;
        });

        event(new CorrectiveActionAssigned($capa, $actor));

        return $capa;
    }
}
