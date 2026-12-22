import { router } from '@inertiajs/react';

import { hasActiveRecordFilters, recordQuery } from '@/lib/records';
import type { RecordFilterOptions, RecordFilterValues } from '@/types';

interface RecordFilterBarProps {
    /** The page URL to re-query (e.g. /data-entry/activities/12 or /consultation/acme/records). */
    action: string;
    options: RecordFilterOptions;
    filters: RecordFilterValues;
    /** Extra query params to preserve across re-queries (e.g. the selected activity). */
    extraQuery?: Record<string, string>;
    /** Inertia partial-reload keys — refresh only what the filter changes. */
    only?: string[];
    onApplyStart?: () => void;
    onApplyFinish?: () => void;
}

/**
 * The record-history filter bar (`designs/22_data_entry_record.html`) — a period date range, the
 * contributor who entered the data, and the record status, as design-system form fields.
 *
 * Each change is an Inertia GET that re-queries the history **server-side** (preserving scroll,
 * replacing history), so the list always reflects the chosen filters. That is deliberate and
 * unchanged: unlike the client-side chips on index pages, these filters run against the whole
 * record table, not just what is loaded. Reused by the data-entry screen and the consultant's
 * read-only browser.
 */
export function RecordFilterBar({
    action,
    options,
    filters,
    extraQuery,
    only,
    onApplyStart,
    onApplyFinish,
}: RecordFilterBarProps) {
    function apply(patch: Partial<RecordFilterValues>): void {
        const next: RecordFilterValues = { ...filters, ...patch };
        router.get(
            action,
            { ...(extraQuery ?? {}), ...recordQuery(next) },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only,
                onStart: onApplyStart,
                onFinish: onApplyFinish,
            },
        );
    }

    return (
        <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'flex-end', gap: 12 }}>
            <div className="form-field" style={{ flex: '1 1 140px', minWidth: 140 }}>
                <label htmlFor="record-from">From</label>
                <input
                    id="record-from"
                    type="date"
                    className="form-input"
                    value={filters.from ?? ''}
                    max={filters.to || undefined}
                    onChange={(e) => apply({ from: e.target.value || null })}
                />
            </div>

            <div className="form-field" style={{ flex: '1 1 140px', minWidth: 140 }}>
                <label htmlFor="record-to">To</label>
                <input
                    id="record-to"
                    type="date"
                    className="form-input"
                    value={filters.to ?? ''}
                    min={filters.from || undefined}
                    onChange={(e) => apply({ to: e.target.value || null })}
                />
            </div>

            <div className="form-field" style={{ flex: '1 1 160px', minWidth: 160 }}>
                <label htmlFor="record-user">By user</label>
                <select
                    id="record-user"
                    className="form-select"
                    value={filters.createdById ?? ''}
                    onChange={(e) => apply({ createdById: e.target.value ? Number(e.target.value) : null })}
                >
                    <option value="">Anyone</option>
                    {options.users.map((user) => (
                        <option key={user.id} value={user.id}>
                            {user.name}
                        </option>
                    ))}
                </select>
            </div>

            {options.statuses.length > 0 && (
                <div className="form-field" style={{ flex: '1 1 150px', minWidth: 150 }}>
                    <label htmlFor="record-status">Status</label>
                    <select
                        id="record-status"
                        className="form-select"
                        value={filters.status ?? ''}
                        onChange={(e) => apply({ status: e.target.value || null })}
                    >
                        <option value="">All</option>
                        {options.statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>
                </div>
            )}

            {hasActiveRecordFilters(filters) && (
                <button
                    type="button"
                    className="btn-secondary"
                    onClick={() => apply({ from: null, to: null, createdById: null, status: null })}
                >
                    Clear
                </button>
            )}
        </div>
    );
}
