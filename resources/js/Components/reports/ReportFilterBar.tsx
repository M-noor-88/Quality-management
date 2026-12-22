import { router } from '@inertiajs/react';

import { Button } from '@/Components/ui/button';
import { hasActiveFilters, reportQuery } from '@/lib/reports';
import type { ReportFilterOptions, ReportFilters } from '@/types';

interface ReportFilterBarProps {
    reportKey: string;
    options: ReportFilterOptions;
    filters: ReportFilters;
    /** Notifies the page so it can show a loading state while the register re-queries. */
    onApplyStart?: () => void;
    onApplyFinish?: () => void;
}

const CONTROL =
    'h-9 rounded-md border border-input bg-card px-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

/**
 * The register filter bar (mirrors the dashboard filter, Design §11.3) — date range + department +
 * management system + a register-specific status. Each change is an Inertia GET that re-queries the
 * register server-side (preserving scroll + replacing history), so the table and the export links
 * always reflect the same filters. The status control hides for aggregate registers with no statuses.
 */
export function ReportFilterBar({
    reportKey,
    options,
    filters,
    onApplyStart,
    onApplyFinish,
}: ReportFilterBarProps) {
    function apply(patch: Partial<ReportFilters>): void {
        const next: ReportFilters = { ...filters, ...patch };
        router.get(`/reports/${reportKey}`, reportQuery(next), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: onApplyStart,
            onFinish: onApplyFinish,
        });
    }

    return (
        <div className="mb-6 flex flex-wrap items-center gap-3 rounded-lg border border-border bg-card p-3">
            <span className="text-xs font-medium text-muted-foreground">Filters</span>

            <div className="flex items-center gap-2">
                <label htmlFor="report-from" className="text-xs text-muted-foreground">
                    From
                </label>
                <input
                    id="report-from"
                    type="date"
                    value={filters.from ?? ''}
                    max={filters.to || undefined}
                    onChange={(e) => apply({ from: e.target.value || null })}
                    className={CONTROL}
                />
                <label htmlFor="report-to" className="text-xs text-muted-foreground">
                    To
                </label>
                <input
                    id="report-to"
                    type="date"
                    value={filters.to ?? ''}
                    min={filters.from || undefined}
                    onChange={(e) => apply({ to: e.target.value || null })}
                    className={CONTROL}
                />
            </div>

            <div className="flex items-center gap-2">
                <label htmlFor="report-department" className="text-xs text-muted-foreground">
                    Department
                </label>
                <select
                    id="report-department"
                    value={filters.departmentId ?? ''}
                    onChange={(e) =>
                        apply({ departmentId: e.target.value ? Number(e.target.value) : null })
                    }
                    className={CONTROL}
                >
                    <option value="">All</option>
                    {options.departments.map((d) => (
                        <option key={d.id} value={d.id}>
                            {d.name}
                        </option>
                    ))}
                </select>
            </div>

            <div className="flex items-center gap-2">
                <label htmlFor="report-ms" className="text-xs text-muted-foreground">
                    Management system
                </label>
                <select
                    id="report-ms"
                    value={filters.managementSystemId ?? ''}
                    onChange={(e) =>
                        apply({ managementSystemId: e.target.value ? Number(e.target.value) : null })
                    }
                    className={CONTROL}
                >
                    <option value="">All</option>
                    {options.managementSystems.map((m) => (
                        <option key={m.id} value={m.id}>
                            {m.name}
                        </option>
                    ))}
                </select>
            </div>

            {options.statuses.length > 0 && (
                <div className="flex items-center gap-2">
                    <label htmlFor="report-status" className="text-xs text-muted-foreground">
                        Status
                    </label>
                    <select
                        id="report-status"
                        value={filters.status ?? ''}
                        onChange={(e) => apply({ status: e.target.value || null })}
                        className={CONTROL}
                    >
                        <option value="">All</option>
                        {options.statuses.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                </div>
            )}

            {hasActiveFilters(filters) && (
                <Button
                    variant="ghost"
                    size="sm"
                    className="h-8"
                    onClick={() => apply({ from: null, to: null, departmentId: null, managementSystemId: null, status: null })}
                >
                    Clear
                </Button>
            )}
        </div>
    );
}
