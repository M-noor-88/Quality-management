import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarClock,
    CircleAlert,
    CircleCheckBig,
    Download,
    ListChecks,
    Plus,
    SearchX,
    TriangleAlert,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { FilterChipGroup, FilterPanel } from '@/Components/data/FilterPanel';
import { FilterToolbar } from '@/Components/data/FilterToolbar';
import { KpiCard } from '@/Components/data/KpiCard';
import { SortableHeader, type Sort } from '@/Components/data/SortableHeader';
import { TableShell } from '@/Components/data/TableShell';
import { FindingSeverityBadge } from '@/Components/findings/FindingSeverityBadge';
import { FindingStatusBadge } from '@/Components/findings/FindingStatusBadge';
import { useLivePoll } from '@/hooks/useLivePoll';
import { AppLayout } from '@/Layouts/AppLayout';
import { downloadCsv } from '@/lib/csv';
import { formatDate, today } from '@/lib/dates';
import type { FindingKpis, FindingRow, FindingSeverity, FindingStatus, SharedProps } from '@/types';

interface FindingsIndexProps {
    findings: FindingRow[];
    kpis: FindingKpis;
}

type StatusFilter = 'all' | FindingStatus;
type SeverityFilter = 'all' | FindingSeverity;
type SortKey = 'title' | 'severity' | 'due';

/** Refresh the list + KPIs in place (partial reload, paused when hidden). */
const LIVE_PROPS = ['findings', 'kpis'];

/** Most urgent first, so sorting by severity puts the findings that matter at the top. */
const SEVERITY_RANK: Record<FindingSeverity, number> = { major: 0, minor: 1, info: 2 };

const STATUS_OPTIONS: { value: StatusFilter; label: string; color?: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'open', label: 'Open', color: 'var(--neutral)' },
    { value: 'in_progress', label: 'In progress', color: 'var(--warn)' },
    { value: 'pending_verification', label: 'Pending verification', color: 'var(--info)' },
    { value: 'closed', label: 'Closed', color: 'var(--ok)' },
    { value: 'reopened', label: 'Reopened', color: 'var(--danger)' },
];

const SEVERITY_OPTIONS: { value: SeverityFilter; label: string; color?: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'major', label: 'Major', color: 'var(--danger)' },
    { value: 'minor', label: 'Minor', color: 'var(--warn)' },
    { value: 'info', label: 'Info', color: 'var(--neutral)' },
];

/**
 * Findings — `designs/23_findings.html` (archetype B). The ISO closed loop as a register:
 * raise → correct → verify → close.
 *
 * The list is department-scoped server-side; search, sort and the two chip groups all run
 * **client-side over the rows already loaded**, which is honest about what the backend does
 * today (every index returns its whole scope in one payload). The KPI band reads the server's
 * own `kpis` prop, so it always describes the full scope even while the table is narrowed.
 */
export default function FindingsIndex({ findings, kpis }: FindingsIndexProps) {
    const user = usePage<SharedProps>().props.auth.user;
    const canRaise = Boolean(user && (user.isAdmin || user.permissions.includes('add')));

    useLivePoll(LIVE_PROPS, 60000);

    const [query, setQuery] = useState('');
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [status, setStatus] = useState<StatusFilter>('all');
    const [severity, setSeverity] = useState<SeverityFilter>('all');
    const [sort, setSort] = useState<Sort<SortKey>>({ key: 'due', dir: 'asc' });

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        const matched = findings.filter((finding) => {
            if (status !== 'all' && finding.status !== status) {
                return false;
            }
            if (severity !== 'all' && finding.severity !== severity) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return (
                finding.title.toLowerCase().includes(term) ||
                String(finding.id).includes(term) ||
                (finding.owner ?? '').toLowerCase().includes(term) ||
                (finding.department ?? '').toLowerCase().includes(term) ||
                (finding.managementSystem ?? '').toLowerCase().includes(term)
            );
        });

        const direction = sort.dir === 'asc' ? 1 : -1;

        return [...matched].sort((a, b) => {
            if (sort.key === 'severity') {
                return (SEVERITY_RANK[a.severity] - SEVERITY_RANK[b.severity]) * direction;
            }
            if (sort.key === 'due') {
                // An undated finding has no deadline to sort by; park it after the dated ones
                // in both directions rather than letting '' sort to one end.
                if (a.dueDate === null || b.dueDate === null) {
                    return a.dueDate === b.dueDate ? 0 : a.dueDate === null ? 1 : -1;
                }

                return a.dueDate.localeCompare(b.dueDate) * direction;
            }

            return a.title.localeCompare(b.title) * direction;
        });
    }, [findings, query, status, severity, sort]);

    const activeFilterCount = (status === 'all' ? 0 : 1) + (severity === 'all' ? 0 : 1);

    function toggleSort(key: SortKey) {
        setSort((previous) =>
            previous.key === key
                ? { key, dir: previous.dir === 'asc' ? 'desc' : 'asc' }
                : { key, dir: 'asc' },
        );
    }

    function clearFilters() {
        setStatus('all');
        setSeverity('all');
        setQuery('');
    }

    /** Exports exactly what the table is showing — the filtered, sorted rows, nothing more. */
    function exportCsv() {
        downloadCsv(
            `findings-${today()}.csv`,
            ['ID', 'Finding', 'Severity', 'Status', 'Management system', 'Department', 'Owner', 'Due', 'Overdue'],
            rows.map((finding) => [
                String(finding.id),
                finding.title,
                finding.severity,
                finding.status,
                finding.managementSystem ?? '',
                finding.department ?? '',
                finding.owner ?? '',
                finding.dueDate ?? '',
                finding.isOverdue ? 'Yes' : 'No',
            ]),
        );
    }

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Findings' }]}
            search={{ placeholder: 'Search findings…', value: query, onChange: setQuery }}
        >
            <Head title="Findings" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Findings</div>
                    <div className="page-subtitle">
                        Track non-conformity through the closed loop: correct, verify, then close. You
                        see the findings raised in your own departments.
                    </div>
                </div>
                <div className="page-actions">
                    <button
                        type="button"
                        className="toolbar-btn"
                        onClick={exportCsv}
                        disabled={rows.length === 0}
                    >
                        <Download aria-hidden /> Export
                    </button>
                    {canRaise && (
                        <Link className="btn-add" href="/findings/create">
                            <Plus aria-hidden /> Raise finding
                        </Link>
                    )}
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="TOTAL"
                    value={kpis.total}
                    sub="Findings raised in your scope"
                    icon={ListChecks}
                    tone="primary"
                />
                <KpiCard
                    label="OPEN"
                    value={kpis.open}
                    sub="Still working through the loop"
                    icon={CircleAlert}
                    tone="warn"
                    modifier={kpis.open > 0 ? 'urgent' : undefined}
                />
                <KpiCard
                    label="OVERDUE"
                    value={kpis.overdue}
                    sub="Past the due date their severity set"
                    icon={CalendarClock}
                    tone="warn"
                    modifier={kpis.overdue > 0 ? 'urgent' : undefined}
                />
                <KpiCard
                    label="CLOSED"
                    value={kpis.closed}
                    sub="Verified, then closed"
                    icon={CircleCheckBig}
                    tone="success"
                    modifier="highlight"
                />
            </div>

            <FilterToolbar
                search={{
                    value: query,
                    onChange: setQuery,
                    placeholder: 'Search by title, ID, owner or department…',
                }}
                filtersOpen={filtersOpen}
                onToggleFilters={() => setFiltersOpen((open) => !open)}
                activeFilterCount={activeFilterCount}
            />

            <FilterPanel
                open={filtersOpen}
                onClear={clearFilters}
                clearDisabled={activeFilterCount === 0 && query === ''}
            >
                <FilterChipGroup<StatusFilter>
                    title="STATUS"
                    value={status}
                    onChange={setStatus}
                    options={STATUS_OPTIONS}
                />
                <FilterChipGroup<SeverityFilter>
                    title="SEVERITY"
                    value={severity}
                    onChange={setSeverity}
                    options={SEVERITY_OPTIONS}
                />
            </FilterPanel>

            {findings.length === 0 ? (
                <EmptyPanel
                    icon={TriangleAlert}
                    title="No findings raised yet"
                    description="Raise one to start tracking a non-conformity, its corrective action and the evidence that closes it."
                    action={
                        canRaise ? (
                            <Link className="btn-add" href="/findings/create">
                                <Plus aria-hidden /> Raise finding
                            </Link>
                        ) : undefined
                    }
                />
            ) : (
                <TableShell count={rows.length} noun="finding">
                    {rows.length === 0 ? (
                        <EmptyPanel
                            inset
                            icon={SearchX}
                            title="No finding matches this filter"
                            description="That may be good news — or widen the status and severity filters to see the rest of the register."
                            action={
                                <button type="button" className="btn-add" onClick={clearFilters}>
                                    Clear filters
                                </button>
                            }
                        />
                    ) : (
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th style={{ width: 84 }}>ID</th>
                                    <SortableHeader
                                        label="Finding"
                                        sortKey="title"
                                        sort={sort}
                                        onSort={toggleSort}
                                    />
                                    <SortableHeader
                                        label="Severity"
                                        sortKey="severity"
                                        sort={sort}
                                        onSort={toggleSort}
                                        width={110}
                                    />
                                    <th style={{ width: 168 }}>Status</th>
                                    <th style={{ width: 140 }}>Owner</th>
                                    <SortableHeader
                                        label="Due"
                                        sortKey="due"
                                        sort={sort}
                                        onSort={toggleSort}
                                        width={120}
                                    />
                                    <th style={{ width: 44 }} />
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((finding) => (
                                    <tr key={finding.id}>
                                        <td>
                                            <span className="cell-id">#{finding.id}</span>
                                        </td>
                                        <td>
                                            <Link href={`/findings/${finding.id}`} className="cell-name">
                                                {finding.title}
                                            </Link>
                                            <div className="cell-role">
                                                {[finding.managementSystem, finding.department]
                                                    .filter((part) => part !== null)
                                                    .join(' · ') || 'Unassigned'}
                                            </div>
                                        </td>
                                        <td>
                                            <FindingSeverityBadge severity={finding.severity} />
                                        </td>
                                        <td>
                                            <FindingStatusBadge status={finding.status} />
                                        </td>
                                        <td>
                                            <span style={{ fontSize: 12.5 }}>
                                                {finding.owner ?? 'Unassigned'}
                                            </span>
                                        </td>
                                        <td>
                                            {finding.dueDate === null ? (
                                                <span className="mono" style={{ fontSize: 12, color: 'var(--muted)' }}>
                                                    —
                                                </span>
                                            ) : (
                                                <span
                                                    className="mono"
                                                    style={
                                                        finding.isOverdue
                                                            ? { fontSize: 12, color: 'var(--danger-ink)', fontWeight: 700 }
                                                            : { fontSize: 12 }
                                                    }
                                                    title={finding.isOverdue ? 'Past its due date' : undefined}
                                                >
                                                    {formatDate(finding.dueDate)}
                                                </span>
                                            )}
                                        </td>
                                        <td>
                                            <Link
                                                className="row-menu-btn is-active"
                                                href={`/findings/${finding.id}`}
                                                title={`Open finding #${finding.id}`}
                                                aria-label={`Open finding #${finding.id}`}
                                            >
                                                <ArrowRight aria-hidden />
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </TableShell>
            )}
        </AppLayout>
    );
}
