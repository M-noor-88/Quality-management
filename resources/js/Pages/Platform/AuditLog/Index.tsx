import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Download, Info, Search, SearchX, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { TableShell } from '@/Components/data/TableShell';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDateTime, today } from '@/lib/dates';
import { ACTION_LABEL } from '@/lib/platform';
import type { PlatformActivityItem } from '@/types';

interface AuditLogIndexProps {
    entries: PlatformActivityItem[];
    limit: number;
}

/**
 * Event groups for the filter chips. Ten raw actions is too many chips to scan, and these four
 * are the questions people actually arrive with: what happened to accounts, who got credentials,
 * who advises whom, and who looked at a client.
 */
const GROUPS: { value: string; label: string; actions: string[] }[] = [
    { value: 'all', label: 'All events', actions: [] },
    {
        value: 'accounts',
        label: 'Accounts',
        actions: ['created_tenant', 'suspended_tenant', 'activated_tenant', 'archived_tenant'],
    },
    { value: 'access', label: 'Access', actions: ['created_admin', 'reset_password'] },
    {
        value: 'consultants',
        label: 'Consultants',
        actions: ['assigned_consultant', 'unassigned_consultant'],
    },
    { value: 'visits', label: 'Visits', actions: ['visited_dashboard', 'opened_consultation'] },
    // Staff acting on their own Console account rather than on a client — these rows carry no
    // organization, which is why the table's client column reads "—" for them.
    { value: 'staff', label: 'Staff accounts', actions: ['changed_password', 'updated_profile'] },
];

/** Status pill per event group — the same colour language as the rest of the Console. */
const ACTION_PILL: Record<string, string> = {
    created_tenant: 'st-active',
    created_admin: 'st-active',
    activated_tenant: 'st-active',
    suspended_tenant: 'st-pending',
    archived_tenant: 'st-inactive',
    reset_password: 'st-pending',
    assigned_consultant: 'st-info',
    unassigned_consultant: 'st-inactive',
    visited_dashboard: 'st-info',
    opened_consultation: 'st-info',
    changed_password: 'st-info',
    updated_profile: 'st-info',
};

/** Friendly mono labels for the properties an audit row can carry. */
const DETAIL_LABEL: Record<string, string> = {
    reason: 'REASON',
    consultant_name: 'CONSULTANT',
    email: 'EMAIL',
    name: 'NAME',
    slug: 'SUBDOMAIN',
    standard: 'STANDARD',
    from_email: 'WAS',
};

/** UTF-8 byte-order mark — without it Excel reads the export as the local codepage. */
const BOM = String.fromCharCode(0xfeff);

function csvCell(value: string): string {
    return `"${value.replace(/"/g, '""')}"`;
}

/** The scalar properties worth printing, in a stable order, as `label → value` pairs. */
function detailPairs(properties: Record<string, unknown> | null): { key: string; value: string }[] {
    if (properties === null) {
        return [];
    }

    return Object.entries(properties)
        .filter(
            ([, value]) =>
                (typeof value === 'string' && value.trim() !== '') ||
                typeof value === 'number' ||
                typeof value === 'boolean',
        )
        .map(([key, value]) => ({
            key: DETAIL_LABEL[key] ?? key.replace(/_/g, ' ').toUpperCase(),
            value: String(value),
        }));
}

/**
 * The Platform Console audit log — `designs/11_console_audit_log.html` (archetype B).
 *
 * Append-only and read-only: nothing in the Console edits or deletes a row, which is the whole
 * point of keeping it. Scoped server-side — a super admin sees the portfolio, a consultant only
 * their assigned organizations.
 */
export default function AuditLogIndex({ entries, limit }: AuditLogIndexProps) {
    const [query, setQuery] = useState('');
    const [group, setGroup] = useState('all');

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();
        const wanted = GROUPS.find((one) => one.value === group)?.actions ?? [];

        return entries.filter((entry) => {
            if (wanted.length > 0 && !wanted.includes(entry.action)) {
                return false;
            }
            if (term === '') {
                return true;
            }

            const haystack = [
                ACTION_LABEL[entry.action] ?? entry.action,
                entry.actor ?? '',
                entry.tenant ?? '',
                ...detailPairs(entry.properties).map((pair) => pair.value),
            ]
                .join(' ')
                .toLowerCase();

            return haystack.includes(term);
        });
    }, [entries, query, group]);

    function exportCsv() {
        const header = ['When', 'Actor', 'Event', 'Organization', 'Details'];
        const body = rows.map((entry) => [
            formatDateTime(entry.createdAt),
            entry.actor ?? 'System',
            ACTION_LABEL[entry.action] ?? entry.action,
            entry.tenant ?? '',
            detailPairs(entry.properties)
                .map((pair) => `${pair.key}: ${pair.value}`)
                .join(' | '),
        ]);
        const rowsCsv = [header, ...body].map((line) => line.map(csvCell).join(',')).join('\r\n');
        const url = URL.createObjectURL(
            new Blob([BOM, rowsCsv], { type: 'text/csv;charset=utf-8' }),
        );
        const link = document.createElement('a');
        link.href = url;
        link.download = `audit-log-${today()}.csv`;
        link.click();
        URL.revokeObjectURL(url);
    }

    return (
        <PlatformLayout
            breadcrumbs={[{ label: 'Audit log' }]}
            search={{ placeholder: 'Search the audit log…', value: query, onChange: setQuery }}
        >
            <Head title="Audit log" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Audit log</div>
                    <div className="page-subtitle">
                        Who changed what, and when. An append-only record — no account can edit or
                        delete a line of it.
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
                </div>
            </div>

            <div className="filter-toolbar">
                <div className="search-box">
                    <Search aria-hidden />
                    <input
                        type="search"
                        value={query}
                        placeholder="Search by person, organization or detail…"
                        aria-label="Search the audit log"
                        onChange={(event) => setQuery(event.target.value)}
                    />
                </div>
                <div className="chip-row" role="group" aria-label="Event type">
                    {GROUPS.map((one) => (
                        <button
                            key={one.value}
                            type="button"
                            className={`chip${group === one.value ? ' active' : ''}`}
                            aria-pressed={group === one.value}
                            onClick={() => setGroup(one.value)}
                        >
                            {one.label}
                        </button>
                    ))}
                </div>
            </div>

            <TableShell count={rows.length} noun="event">
                {entries.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={ShieldCheck}
                        title="Nothing recorded yet"
                        description="Onboarding, suspensions, credential resets, consultant assignments and client visits all land here."
                    />
                ) : rows.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={SearchX}
                        title="No event matches this filter"
                        description="Try another search term, or set the event type back to All."
                        action={
                            <button
                                type="button"
                                className="btn-add"
                                onClick={() => {
                                    setQuery('');
                                    setGroup('all');
                                }}
                            >
                                Clear filters
                            </button>
                        }
                    />
                ) : (
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th style={{ width: 150 }}>When</th>
                                <th style={{ width: 170 }}>Actor</th>
                                <th style={{ width: 190 }}>Event</th>
                                <th style={{ width: 180 }}>Organization</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((entry) => {
                                const pairs = detailPairs(entry.properties);

                                return (
                                    <tr key={entry.id}>
                                        <td>
                                            <span className="mono" style={{ fontSize: 11.5 }}>
                                                {formatDateTime(entry.createdAt)}
                                            </span>
                                        </td>
                                        <td>
                                            <div className="cell-name">
                                                {entry.actor ?? 'System'}
                                            </div>
                                        </td>
                                        <td>
                                            <span
                                                className={`status-pill ${ACTION_PILL[entry.action] ?? 'st-inactive'}`}
                                            >
                                                <span className="dot" aria-hidden />
                                                {ACTION_LABEL[entry.action] ?? entry.action}
                                            </span>
                                        </td>
                                        <td>
                                            {entry.tenant === null ? (
                                                <span
                                                    style={{ fontSize: 12, color: 'var(--muted)' }}
                                                >
                                                    —
                                                </span>
                                            ) : entry.tenantSlug === null ? (
                                                <span style={{ fontSize: 12.5 }}>
                                                    {entry.tenant}
                                                </span>
                                            ) : (
                                                <Link
                                                    className="cell-name"
                                                    href={`/organizations/${entry.tenantSlug}`}
                                                >
                                                    {entry.tenant}
                                                </Link>
                                            )}
                                        </td>
                                        <td>
                                            {pairs.length === 0 ? (
                                                <span
                                                    style={{ fontSize: 12, color: 'var(--muted)' }}
                                                >
                                                    —
                                                </span>
                                            ) : (
                                                <>
                                                    {pairs.slice(0, 2).map((pair) => (
                                                        <div className="chg" key={pair.key}>
                                                            <span className="k">{pair.key}</span>
                                                            <ArrowRight
                                                                className="ar"
                                                                aria-hidden
                                                            />
                                                            <span className="n">{pair.value}</span>
                                                        </div>
                                                    ))}
                                                    {pairs.length > 2 && (
                                                        <span className="tag more">
                                                            +{pairs.length - 2} more
                                                        </span>
                                                    )}
                                                </>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                )}
            </TableShell>

            <div className="note info" style={{ marginTop: 14 }}>
                <Info aria-hidden />
                <div>
                    This page shows the <b>{limit}</b> most recent events. The log itself is
                    append-only — the Console writes to it and never edits or removes a row, which
                    is what makes it usable as evidence during a certification audit.
                </div>
            </div>
        </PlatformLayout>
    );
}
