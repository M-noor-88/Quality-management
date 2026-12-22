<?php

declare(strict_types=1);

namespace App\Modules\Reports\Reports;

use App\Modules\Findings\Models\Finding;
use App\Modules\Reports\Support\ReportFilters;
use App\Modules\Structure\Models\ManagementSystem;
use Illuminate\Database\Eloquent\Builder;

/**
 * Compliance by Standard — the compliance posture per management system: open / closed / overdue
 * findings and the closure rate. Overdue is derived in SQL (`status <> 'closed' AND due_date <
 * current_date`), mirroring Finding::isOverdue. An aggregate register, so it carries no per-row
 * status filter. Department-scoped server-side for non-admins (AC-6); only standards with at least
 * one finding in scope appear.
 */
final class ComplianceByStandard implements Report
{
    /**
     * @param  list<int>|null  $deptIds  null = all departments (admin)
     */
    public function __construct(private readonly ?array $deptIds) {}

    public function columns(): array
    {
        return ['Management System', 'Standard', 'Open', 'Closed', 'Overdue', 'Closure Rate %'];
    }

    public function rows(ReportFilters $filters): array
    {
        $aggregates = $this->base($filters)
            ->selectRaw(
                "management_system_id,
                 count(*) as total,
                 count(*) filter (where status = 'closed') as closed,
                 count(*) filter (where status <> 'closed' and due_date is not null and due_date < current_date) as overdue"
            )
            ->groupBy('management_system_id')
            ->get();

        if ($aggregates->isEmpty()) {
            return [];
        }

        /** @var array<int, string> $names */
        $names = ManagementSystem::query()
            ->whereIn('id', $aggregates->pluck('management_system_id')->all())
            ->orderBy('name')
            ->get(['id', 'name', 'standard_code'])
            ->keyBy('id')
            ->all();

        $rows = [];
        foreach ($aggregates as $row) {
            $msId = (int) $row->management_system_id;
            $ms = $names[$msId] ?? null;
            $total = (int) $row->total;
            $closed = (int) $row->closed;

            $rows[] = [
                'name' => $ms?->name ?? '—',
                'cells' => [
                    $ms?->name ?? '—',
                    $ms?->standard_code ?? '—',
                    $total - $closed,
                    $closed,
                    (int) $row->overdue,
                    $total > 0 ? round($closed / $total * 100, 1) : 0.0,
                ],
            ];
        }

        // Order by management-system name (the grouped query has no inherent order).
        usort($rows, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

        return array_map(static fn (array $r): array => $r['cells'], $rows);
    }

    /**
     * The scoped/filtered findings query the aggregates run over.
     *
     * @return Builder<Finding>
     */
    private function base(ReportFilters $filters): Builder
    {
        $query = Finding::query();

        if ($this->deptIds !== null) {
            $query->whereIn('department_id', $this->deptIds);
        }
        if ($filters->departmentId !== null) {
            $query->where('department_id', $filters->departmentId);
        }
        if ($filters->managementSystemId !== null) {
            $query->where('management_system_id', $filters->managementSystemId);
        }
        if ($filters->from !== null) {
            $query->whereDate('created_at', '>=', $filters->from);
        }
        if ($filters->to !== null) {
            $query->whereDate('created_at', '<=', $filters->to);
        }

        return $query;
    }
}
