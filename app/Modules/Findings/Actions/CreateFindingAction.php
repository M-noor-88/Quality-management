<?php

declare(strict_types=1);

namespace App\Modules\Findings\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Enums\FindingSeverity;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Events\FindingAssigned;
use App\Modules\Findings\Models\Finding;
use Illuminate\Support\Carbon;

/**
 * Raises a finding (status `open`) against a management system + department, with an owner. The SLA
 * `due_date` is derived from the severity at creation (Major 30 / Minor 60 / Info 90 days from
 * today); `raised_by` is the actor. Audited via LogsActivity on the model.
 */
final class CreateFindingAction
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, User $actor): Finding
    {
        $severity = $input['severity'] instanceof FindingSeverity
            ? $input['severity']
            : FindingSeverity::from((string) $input['severity']);

        $finding = Finding::query()->create([
            'activity_record_id' => $input['activity_record_id'] ?? null,
            'title' => $input['title'],
            'severity' => $severity,
            'management_system_id' => $input['management_system_id'],
            'department_id' => $input['department_id'],
            'owner_id' => $input['owner_id'],
            'clause_ref' => $input['clause_ref'] ?? null,
            'description' => $input['description'] ?? null,
            'status' => FindingStatus::Open,
            'due_date' => Carbon::today()->addDays($severity->slaDays()),
            'raised_by' => $actor->id,
        ]);

        // The owner gets a task + an in-app alert (Notifications module listens — Sprint 12).
        event(new FindingAssigned($finding, $actor));

        return $finding;
    }
}
