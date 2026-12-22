<?php

declare(strict_types=1);

namespace App\Modules\Reports\Reports;

use App\Modules\Findings\Models\CorrectiveAction;
use App\Modules\Reports\Support\ReportFilters;
use Illuminate\Database\Eloquent\Builder;

/**
 * Corrective Action Log — every CAPA across all findings, with its root cause, owner, status and the
 * single-approver verification (D4). Department + management-system scope live on the parent finding,
 * so they are applied through `whereHas('finding', …)`; the status filter is the *action* status.
 * Department-scoped server-side for non-admins (AC-6).
 */
final class CapaLog implements Report
{
    /**
     * @param  list<int>|null  $deptIds  null = all departments (admin)
     */
    public function __construct(private readonly ?array $deptIds) {}

    public function columns(): array
    {
        return [
            'Finding', 'Root Cause', 'Action Plan', 'Owner', 'Status',
            'Target Date', 'Implemented On', 'Verified By', 'Verified On',
        ];
    }

    public function rows(ReportFilters $filters): array
    {
        $query = CorrectiveAction::query()
            ->with(['finding', 'owner', 'verifiedBy'])
            ->whereHas('finding', function (Builder $f) use ($filters): void {
                if ($this->deptIds !== null) {
                    $f->whereIn('department_id', $this->deptIds);
                }
                if ($filters->departmentId !== null) {
                    $f->where('department_id', $filters->departmentId);
                }
                if ($filters->managementSystemId !== null) {
                    $f->where('management_system_id', $filters->managementSystemId);
                }
            })
            ->orderByDesc('created_at');

        if ($filters->status !== null) {
            $query->where('status', $filters->status);
        }
        if ($filters->from !== null) {
            $query->whereDate('created_at', '>=', $filters->from);
        }
        if ($filters->to !== null) {
            $query->whereDate('created_at', '<=', $filters->to);
        }

        return $query->get()->map(static fn (CorrectiveAction $c): array => [
            $c->finding?->title,
            $c->root_cause,
            $c->action_plan,
            $c->owner?->name,
            $c->status->label(),
            $c->target_date?->toDateString(),
            $c->implemented_at?->toDateString(),
            $c->verifiedBy?->name,
            $c->verified_at?->toDateString(),
        ])->all();
    }
}
