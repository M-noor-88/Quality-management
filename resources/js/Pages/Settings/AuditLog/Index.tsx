import { Head, router } from '@inertiajs/react';
import {
    ArrowRight,
    Download,
    Info,
    Lock,
    ScrollText,
    Search,
    SearchX,
    ShieldCheck,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { TableShell } from '@/Components/data/TableShell';
import { SlidePanel } from '@/Components/ui/SlidePanel';
import { AppLayout } from '@/Layouts/AppLayout';
import { downloadCsv } from '@/lib/csv';
import { formatDateTime, today } from '@/lib/dates';
import type { AuditEntry, AuditFilters } from '@/types';

interface AuditLogIndexProps {
    entries: AuditEntry[];
    filters: AuditFilters;
    limit: number;
    users: { id: number; name: string }[];
    subjectTypes: { value: string; label: string }[];
}

/** The three events `LogsActivity` records, and the pill each one wears. */
const EVENTS: { value: string; label: string; pill: string; color: string }[] = [
    { value: 'created', label: 'Created', pill: 'st-active', color: 'var(--ok)' },
    { value: 'updated', label: 'Updated', pill: 'st-info', color: 'var(--info)' },
    { value: 'deleted', label: 'Deleted', pill: 'st-rejected', color: 'var(--danger)' },
];

function eventMeta(event: string | null) {
    return EVENTS.find((one) => one.value === event);
}

/** `Finding #12` — the subject a row is about, or an em dash when the event has none. */
function subjectLabel(entry: AuditEntry): string {
    if (entry.subjectType === null) {
        return '—';
    }

    return entry.subjectId === null
        ? entry.subjectType
        : `${entry.subjectType} #${entry.subjectId}`;
}

/**
 * The workspace audit trail — `designs/35_ws_audit_log.html` (archetype B), admin-only.
 *
 * Append-only at the database (R14): nothing on this page, and no account in the workspace, can
 * edit or remove a line of it. That is precisely what makes it usable as evidence during a
 * certification audit, so the page says so rather than leaving the reader to assume it.
 *
 * The user filter is a server round-trip (the log is capped at the most recent N rows, so
 * narrowing it server-side genuinely changes what you get back). Search and the event chips are
 * client-side over the rows already loaded.
 */
export default function AuditLogIndex({
    entries,
    filters,
    limit,
    users,
    subjectTypes,
}: AuditLogIndexProps) {
    const [query, setQuery] = useState('');
    const [event, setEvent] = useState('all');
    const [detail, setDetail] = useState<AuditEntry | null>(null);

    function applyFilter(next: Partial<AuditFilters>) {
        const merged = { ...filters, ...next };

        router.get(
            '/settings/audit',
            {
                causer_id: merged.causerId ?? undefined,
                subject_type: merged.subjectType ?? undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        return entries.filter((entry) => {
            if (event !== 'all' && entry.event !== event) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return [
                entry.causer ?? 'System',
                entry.description,
                subjectLabel(entry),
                ...entry.changes.flatMap((change) => [
                    change.field,
                    change.old ?? '',
                    change.new ?? '',
                ]),
            ]
                .join(' ')
                .toLowerCase()
                .includes(term);
        });
    }, [entries, query, event]);

    function exportCsv() {
        downloadCsv(
            `audit-log-${today()}.csv`,
            ['When', 'User', 'Event', 'Subject', 'Changes'],
            rows.map((entry) => [
                formatDateTime(entry.at),
                entry.causer ?? 'System',
                entry.event ?? entry.description,
                subjectLabel(entry),
                entry.changes
                    .map((change) => `${change.field}: ${change.old ?? '∅'} → ${change.new ?? '∅'}`)
                    .join(' | '),
            ]),
        );
    }

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Settings' }, { label: 'Audit log' }]}
            search={{ placeholder: 'Search the audit log…', value: query, onChange: setQuery }}
        >
            <Head title="Audit log" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Audit log</div>
                    <div className="page-subtitle">
                        Who changed what, and when, inside your workspace — an append-only record
                        that no account can edit or delete, including an administrator&rsquo;s.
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
                        placeholder="Search by person, subject or changed field…"
                        aria-label="Search the audit log"
                        onChange={(e) => setQuery(e.target.value)}
                    />
                </div>

                {/* `.filter-toolbar` is a four-column grid, so every direct child takes a cell —
                    these two selects name themselves rather than carrying a sibling <label>. */}
                <select
                    id="filter-user"
                    className="form-select"
                    style={{ maxWidth: 220 }}
                    aria-label="Filter by user"
                    value={filters.causerId ?? ''}
                    onChange={(e) =>
                        applyFilter({ causerId: e.target.value ? Number(e.target.value) : null })
                    }
                >
                    <option value="">All users</option>
                    {users.map((user) => (
                        <option key={user.id} value={user.id}>
                            {user.name}
                        </option>
                    ))}
                </select>

                <select
                    id="filter-subject"
                    className="form-select"
                    style={{ maxWidth: 220 }}
                    aria-label="Filter by subject"
                    value={filters.subjectType ?? ''}
                    onChange={(e) => applyFilter({ subjectType: e.target.value || null })}
                >
                    <option value="">All subjects</option>
                    {subjectTypes.map((subject) => (
                        <option key={subject.value} value={subject.value}>
                            {subject.label}
                        </option>
                    ))}
                </select>

                <div className="chip-row" role="group" aria-label="Event type">
                    <button
                        type="button"
                        className={`chip${event === 'all' ? ' active' : ''}`}
                        aria-pressed={event === 'all'}
                        onClick={() => setEvent('all')}
                    >
                        All events
                    </button>
                    {EVENTS.map((one) => (
                        <button
                            key={one.value}
                            type="button"
                            className={`chip${event === one.value ? ' active' : ''}`}
                            aria-pressed={event === one.value}
                            onClick={() => setEvent(one.value)}
                        >
                            {one.label}
                        </button>
                    ))}
                </div>
            </div>

            <TableShell
                count={rows.length}
                noun="event"
                actions={
                    <span style={{ fontSize: 12, color: 'var(--muted)', fontWeight: 500 }}>
                        Open a row to read the whole change
                    </span>
                }
            >
                {entries.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={ScrollText}
                        title="Nothing recorded yet"
                        description="Findings, corrective actions, users, departments and structure changes all land here as they happen."
                    />
                ) : rows.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={SearchX}
                        title="No event matches this filter"
                        description="Try another search term, or set the event type back to All events."
                        action={
                            <button
                                type="button"
                                className="btn-add"
                                onClick={() => {
                                    setQuery('');
                                    setEvent('all');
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
                                <th style={{ width: 170 }}>User</th>
                                <th style={{ width: 130 }}>Event</th>
                                <th style={{ width: 190 }}>Subject</th>
                                <th>Change</th>
                                <th style={{ width: 44 }} />
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((entry) => {
                                const meta = eventMeta(entry.event);

                                return (
                                    <tr key={entry.id}>
                                        <td>
                                            <span className="mono" style={{ fontSize: 11.5 }}>
                                                {formatDateTime(entry.at)}
                                            </span>
                                        </td>
                                        <td>
                                            <div className="cell-name">
                                                {entry.causer ?? 'System'}
                                            </div>
                                        </td>
                                        <td>
                                            <span
                                                className={`status-pill ${meta?.pill ?? 'st-inactive'}`}
                                            >
                                                <span className="dot" aria-hidden />
                                                {meta?.label ?? entry.description}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="cell-id">{subjectLabel(entry)}</span>
                                        </td>
                                        <td>
                                            {entry.changes.length === 0 ? (
                                                <span
                                                    style={{ fontSize: 12, color: 'var(--muted)' }}
                                                >
                                                    —
                                                </span>
                                            ) : (
                                                <>
                                                    {entry.changes.slice(0, 2).map((change) => (
                                                        <div className="chg" key={change.field}>
                                                            <span className="k">
                                                                {change.field}
                                                            </span>
                                                            <span className="o">
                                                                {change.old ?? '—'}
                                                            </span>
                                                            <ArrowRight
                                                                className="ar"
                                                                aria-hidden
                                                            />
                                                            <span className="n">
                                                                {change.new ?? '—'}
                                                            </span>
                                                        </div>
                                                    ))}
                                                    {entry.changes.length > 2 && (
                                                        <span className="tag more">
                                                            +{entry.changes.length - 2} more
                                                        </span>
                                                    )}
                                                </>
                                            )}
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                className="row-menu-btn"
                                                title="Open this event"
                                                aria-label={`Open the ${entry.event ?? 'event'} on ${subjectLabel(entry)}`}
                                                onClick={() => setDetail(entry)}
                                            >
                                                <Search aria-hidden />
                                            </button>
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
                    This page shows the <b>{limit}</b> most recent events. Your QMS
                    consultant&rsquo;s actions appear here too, under their own name — they can
                    write guidance, and they can never change your data.
                </div>
            </div>

            <SlidePanel
                open={detail !== null}
                onClose={() => setDetail(null)}
                title={detail === null ? 'Event' : subjectLabel(detail)}
                subtitle={
                    detail === null
                        ? undefined
                        : `${formatDateTime(detail.at)} · ${detail.causer ?? 'System'}`
                }
                icon={
                    <span className="sq-ic primary" aria-hidden>
                        <ShieldCheck />
                    </span>
                }
                footer={
                    <>
                        <div className="panel-footer-status">
                            <Lock aria-hidden /> Append-only record
                        </div>
                        <button
                            type="button"
                            className="btn-secondary"
                            onClick={() => setDetail(null)}
                        >
                            Close
                        </button>
                    </>
                }
            >
                {detail !== null && (
                    <>
                        <div className="info-grid" style={{ marginBottom: 18 }}>
                            <div className="info-item">
                                <div className="il">EVENT</div>
                                <div className="iv">
                                    <span
                                        className={`status-pill ${eventMeta(detail.event)?.pill ?? 'st-inactive'}`}
                                    >
                                        <span className="dot" aria-hidden />
                                        {eventMeta(detail.event)?.label ?? detail.description}
                                    </span>
                                </div>
                            </div>
                            <div className="info-item">
                                <div className="il">FIELDS CHANGED</div>
                                <div className="iv mono">{detail.changes.length}</div>
                            </div>
                            <div className="info-item">
                                <div className="il">USER</div>
                                <div className="iv">{detail.causer ?? 'System'}</div>
                            </div>
                            <div className="info-item">
                                <div className="il">WHEN</div>
                                <div className="iv mono">{formatDateTime(detail.at)}</div>
                            </div>
                        </div>

                        {detail.changes.length === 0 ? (
                            <div className="field-hint">
                                This event records no field-level diff — it is the action itself
                                that was logged.
                            </div>
                        ) : (
                            detail.changes.map((change) => (
                                <div className="chg" key={change.field} style={{ marginBottom: 8 }}>
                                    <span className="k">{change.field}</span>
                                    <span className="o">{change.old ?? '—'}</span>
                                    <ArrowRight className="ar" aria-hidden />
                                    <span className="n">{change.new ?? '—'}</span>
                                </div>
                            ))
                        )}
                    </>
                )}
            </SlidePanel>
        </AppLayout>
    );
}
