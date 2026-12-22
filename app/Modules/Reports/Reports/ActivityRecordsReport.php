<?php

declare(strict_types=1);

namespace App\Modules\Reports\Reports;

use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Reports\Support\ReportFilters;
use Illuminate\Database\Eloquent\Builder;

/**
 * Activity Records — submitted records and their **report-flagged** field values for a period. Records
 * hang off activities → processes, where the department + management system live, so scope/filters
 * apply through `whereHas('activity.process', …)`. One row per record × field flagged `show_in_report`
 * (a record with no flagged values still contributes a header row), so the table stays rectangular
 * across activities with different fields. Department-scoped server-side for non-admins (AC-6).
 */
final class ActivityRecordsReport implements Report
{
    /**
     * @param  list<int>|null  $deptIds  null = all departments (admin)
     */
    public function __construct(private readonly ?array $deptIds) {}

    public function columns(): array
    {
        return ['Department', 'Activity', 'Period', 'Status', 'Field', 'Value', 'Recorded By', 'Recorded On'];
    }

    public function rows(ReportFilters $filters): array
    {
        $records = ActivityRecord::query()
            ->with([
                'activity.process.department',
                'creator',
                'fieldValues' => fn ($q) => $q->whereHas('field', fn (Builder $f) => $f->where('show_in_report', true)),
                'fieldValues.field',
            ])
            ->whereHas('activity.process', function (Builder $p) use ($filters): void {
                if ($this->deptIds !== null) {
                    $p->whereIn('department_id', $this->deptIds);
                }
                if ($filters->departmentId !== null) {
                    $p->where('department_id', $filters->departmentId);
                }
                if ($filters->managementSystemId !== null) {
                    $p->where('management_system_id', $filters->managementSystemId);
                }
            })
            ->orderByDesc('period_date')
            ->orderByDesc('id');

        if ($filters->status !== null) {
            $records->where('status', $filters->status);
        }
        if ($filters->from !== null) {
            $records->whereDate('period_date', '>=', $filters->from);
        }
        if ($filters->to !== null) {
            $records->whereDate('period_date', '<=', $filters->to);
        }

        $rows = [];
        foreach ($records->get() as $record) {
            $base = [
                $record->activity?->process?->department?->name,
                $record->activity?->name,
                $record->period_date?->toDateString(),
                $record->status->label(),
            ];
            $tail = [$record->creator?->name, $record->created_at?->toDateString()];

            $values = $record->fieldValues;
            if ($values->isEmpty()) {
                $rows[] = [...$base, '—', '—', ...$tail];

                continue;
            }

            foreach ($values as $value) {
                $rows[] = [...$base, $value->field?->name ?? '—', $this->display($value), ...$tail];
            }
        }

        return $rows;
    }

    /** The field value's scalar as a display string (booleans → Yes/No; null → em dash). */
    private function display(FieldValue $value): string
    {
        $scalar = $value->scalar();

        return match (true) {
            $scalar === null => '—',
            is_bool($scalar) => $scalar ? 'Yes' : 'No',
            default => (string) $scalar,
        };
    }
}
