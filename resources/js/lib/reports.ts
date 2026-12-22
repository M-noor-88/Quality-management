import type { ReportExportFormat, ReportFilters } from '@/types';

/**
 * The active filters as URL query params (snake_case, drops empties) — the same shape the server's
 * ReportFilters DTO reads. Shared by the filter bar (Inertia GET) and the export links so the table
 * and its download always reflect the same filter set.
 */
export function reportQuery(filters: ReportFilters): Record<string, string> {
    const params: Record<string, string> = {};
    if (filters.from) params.from = filters.from;
    if (filters.to) params.to = filters.to;
    if (filters.departmentId) params.department_id = String(filters.departmentId);
    if (filters.managementSystemId) params.management_system_id = String(filters.managementSystemId);
    if (filters.status) params.status = filters.status;

    return params;
}

/** The download URL for a register export in the given format, carrying the current filters. */
export function reportExportUrl(
    reportKey: string,
    format: ReportExportFormat,
    filters: ReportFilters,
): string {
    const params = new URLSearchParams({ format, ...reportQuery(filters) });

    return `/reports/${reportKey}/export?${params.toString()}`;
}

/** True when any filter is set (drives the "Clear" affordance). */
export function hasActiveFilters(filters: ReportFilters): boolean {
    return Boolean(
        filters.from ||
            filters.to ||
            filters.departmentId ||
            filters.managementSystemId ||
            filters.status,
    );
}
