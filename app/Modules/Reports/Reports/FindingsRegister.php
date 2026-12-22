<?php

declare(strict_types=1);

namespace App\Modules\Reports\Reports;

use App\Modules\Findings\Models\Finding;
use App\Modules\Reports\Support\ReportFilters;
use Illuminate\Database\Eloquent\Builder;

/**
 * Findings Register — every non-conformity with its severity, status, ownership and SLA. Overdue is
 * derived (`due_date < today` and not closed), never stored — the same rule as Finding::isOverdue
 * (Sprint 11). Department-scoped server-side for non-admins (AC-6).
 */
final class FindingsRegister implements Report
{
    /**
     * @param  list<int>|null  $deptIds  null = all departments (admin)
     */
    public function __construct(private readonly ?array $deptIds) {}

    public function columns(): array
    {
        return [
            'Title', 'Severity', 'Status', 'Management System', 'Department',
            'Owner', 'Raised By', 'Raised On', 'Due Date', 'Overdue', 'Closed On',
        ];
    }

    public function rows(ReportFilters $filters): array
    {
        $query = Finding::query()
            ->with(['managementSystem', 'department', 'owner', 'raisedBy'])
            ->orderByDesc('created_at');

        if ($this->deptIds !== null) {
            $query->whereIn('department_id', $this->deptIds);
        }
        if ($filters->departmentId !== null) {
            $query->where('department_id', $filters->departmentId);
        }
        if ($filters->managementSystemId !== null) {
            $query->where('management_system_id', $filters->managementSystemId);
        }
        if ($filters->status !== null) {
            $query->where('status', $filters->status);
        }
        $this->applyDateRange($query, $filters);

        return $query->get()->map(static fn (Finding $f): array => [
            $f->title,
            $f->severity->label(),
            $f->status->label(),
            $f->managementSystem?->name,
            $f->department?->name,
            $f->owner?->name,
            $f->raisedBy?->name,
            $f->created_at?->toDateString(),
            $f->due_date?->toDateString(),
            $f->isOverdue() ? 'Yes' : 'No',
            $f->closed_at?->toDateString(),
        ])->all();
    }

    /**
     * @param  Builder<Finding>  $query
     */
    private function applyDateRange(Builder $query, ReportFilters $filters): void
    {
        if ($filters->from !== null) {
            $query->whereDate('created_at', '>=', $filters->from);
        }
        if ($filters->to !== null) {
            $query->whereDate('created_at', '<=', $filters->to);
        }
    }
}
