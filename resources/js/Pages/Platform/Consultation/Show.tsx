import { Head, Link, useForm } from '@inertiajs/react';
import {
    Activity,
    ArrowLeft,
    CalendarClock,
    ChartColumn,
    CircleAlert,
    CircleCheck,
    ClipboardList,
    Database,
    Info,
    LayoutDashboard,
    MessageSquare,
    MessagesSquare,
    ScrollText,
    Send,
    ShieldCheck,
    TrendingUp,
    TriangleAlert,
    Users,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { ChartBars } from '@/Components/charts/ChartBars';
import { DistributionBars, type DistributionRow } from '@/Components/data/DistributionBars';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { TableShell } from '@/Components/data/TableShell';
import { FindingSeverityBadge } from '@/Components/findings/FindingSeverityBadge';
import { FindingStatusBadge } from '@/Components/findings/FindingStatusBadge';
import { OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';
import { panelId, SegmentedTabs, tabId, type SegmentedTab } from '@/Components/ui/SegmentedTabs';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate, formatDateTime } from '@/lib/dates';
import type {
    ChartData,
    ConsultationFindingRow,
    ConsultationNote,
    ConsultationOverview,
    ConsultationWorkspaceOrg,
} from '@/types';

interface ShowProps {
    organization: ConsultationWorkspaceOrg;
    overview: ConsultationOverview;
    findings: ConsultationFindingRow[];
    notes: ConsultationNote[];
    standards: { id: number; name: string }[];
}

const TAB_IDS = 'consultation';

/** How many feed entries the activity card shows before deferring. */
const FEED_LIMIT = 8;

/** Severity keeps its fixed colours in every theme, so the bars name them directly. */
const SEVERITY_TONE: Record<string, DistributionRow['tone']> = {
    Major: 'danger',
    Minor: 'warn',
};

/** `2026-08` → `08`. */
function monthLabel(category: string): string {
    return category.slice(5, 7);
}

/** Turn a pie payload (labels + values) into labelled bars, as a share of their own total. */
function pieRows(data: ChartData | null, tone?: (label: string) => DistributionRow['tone']): DistributionRow[] {
    if (data === null || data.type !== 'pie') {
        return [];
    }
    const total = data.values.reduce((sum, value) => sum + value, 0);

    return data.labels.map((label, index) => {
        const value = data.values[index] ?? 0;

        return {
            label,
            meta: String(value),
            percent: total > 0 ? (value / total) * 100 : 0,
            tone: tone?.(label),
        };
    });
}

/** Turn a single-series bar payload into labelled bars, as a share of their own total. */
function barRows(data: ChartData | null): DistributionRow[] {
    if (data === null || data.type !== 'bar') {
        return [];
    }
    const series = data.series[0]?.data ?? [];
    const total = series.reduce((sum: number, value) => sum + (value ?? 0), 0);

    return data.categories.map((label, index) => {
        const value = series[index] ?? 0;

        return { label, meta: String(value), percent: total > 0 ? (value / total) * 100 : 0 };
    });
}

/**
 * A client's read-only consultation workspace — `designs/07_console_consultation_client.html`.
 *
 * Three tabs: **Overview** mirrors the org admin's executive dashboard (whole-org KPIs, the
 * findings trend, where risk sits and what has been happening); **Findings** lists them all,
 * each opening its own thread; **Recommendations** is the board the consultant writes and the
 * org admin acknowledges.
 *
 * Everything here is read-only except posting a comment or a recommendation — and that is
 * enforced server-side, not by hiding buttons: no edit, structure or evidence route is exposed
 * to the platform guard at all.
 */
export default function Show({ organization, overview, findings, notes, standards }: ShowProps) {
    const { kpis, schedule, trend, severity, byStandard, feed } = overview;
    const [tab, setTab] = useState('overview');

    const note = useForm<{ title: string; body: string; management_system_id: number | '' }>({
        title: '',
        body: '',
        management_system_id: '',
    });

    function submitNote(e: FormEvent) {
        e.preventDefault();
        note.post(`/consultation/${organization.slug}/notes`, {
            preserveScroll: true,
            onSuccess: () => note.reset(),
        });
    }

    const tabs: SegmentedTab[] = [
        { value: 'overview', label: 'Overview', icon: LayoutDashboard },
        { value: 'findings', label: 'Findings', icon: TriangleAlert, count: findings.length },
        { value: 'notes', label: 'Recommendations', icon: MessagesSquare, count: notes.length },
    ];

    const severityRows = pieRows(severity, (label) => SEVERITY_TONE[label]);
    const standardRows = barRows(byStandard);
    const recentFeed = feed.slice(0, FEED_LIMIT);

    return (
        <PlatformLayout
            breadcrumbs={[
                { label: 'Consultation', href: '/consultation' },
                { label: organization.name },
            ]}
        >
            <Head title={`Consultation · ${organization.name}`} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">{organization.name}</div>
                    <div className="page-subtitle">
                        A read-only review space: you see the client’s data and leave written
                        guidance, and change nothing inside their workspace.
                    </div>
                </div>
                <div className="page-actions">
                    <OrgStatusBadge status={organization.status} />
                    <span className="status-pill st-info">
                        <span className="dot" aria-hidden />
                        Read only
                    </span>
                    <Link className="toolbar-btn" href={`/consultation/${organization.slug}/records`}>
                        <Database aria-hidden /> Data records
                    </Link>
                    <Link className="toolbar-btn" href="/consultation">
                        <ArrowLeft aria-hidden /> All clients
                    </Link>
                </div>
            </div>

            <SegmentedTabs
                idBase={TAB_IDS}
                tabs={tabs}
                value={tab}
                onChange={setTab}
                ariaLabel="Consultation sections"
            />

            {/* ── Overview ─────────────────────────────────────────────────────────────── */}
            <div
                role="tabpanel"
                id={panelId(TAB_IDS, 'overview')}
                aria-labelledby={tabId(TAB_IDS, 'overview')}
                hidden={tab !== 'overview'}
            >
                <div className="kpi-grid">
                    <KpiCard
                        label="OPEN FINDINGS"
                        value={kpis.openFindings}
                        sub="Awaiting a corrective action"
                        icon={CircleAlert}
                        tone="warn"
                        modifier={kpis.openFindings > 0 ? 'urgent' : undefined}
                    />
                    <KpiCard
                        label="OVERDUE FINDINGS"
                        value={kpis.overdueFindings}
                        sub="Past the agreed due date"
                        icon={TriangleAlert}
                        tone="warn"
                        modifier={kpis.overdueFindings > 0 ? 'urgent' : undefined}
                    />
                    <KpiCard
                        label="CLOSED"
                        value={kpis.closedFindings}
                        sub="Verified and closed out"
                        icon={CircleCheck}
                        tone="success"
                        modifier="highlight"
                    />
                    <KpiCard
                        label="CLOSURE RATE"
                        value={kpis.closureRate}
                        percent
                        sub="Share of all findings closed"
                        icon={TrendingUp}
                        tone="success"
                    />
                </div>

                <div className="kpi-grid">
                    <KpiCard
                        label="ACTIVITIES"
                        value={kpis.activeActivities}
                        sub="Active in the quality system"
                        icon={Activity}
                        tone="primary"
                    />
                    <KpiCard
                        label="USERS"
                        value={organization.usersCount}
                        sub="People in this workspace"
                        icon={Users}
                        tone="info"
                    />
                    <KpiCard
                        label="OVERDUE ACTIVITIES"
                        value={schedule.overdue}
                        sub="Scheduled data not entered on time"
                        icon={ClipboardList}
                        tone="warn"
                        modifier={schedule.overdue > 0 ? 'urgent' : undefined}
                    />
                    <KpiCard
                        label="DUE SOON"
                        value={schedule.dueSoon}
                        sub="Scheduled within the reminder window"
                        icon={CalendarClock}
                        tone="primary"
                    />
                </div>

                <div className="grid-2">
                    <div className="stack">
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <ChartColumn />
                                        </span>
                                        Findings: opened vs closed
                                    </div>
                                    <div className="subtitle">This client, over the last six months</div>
                                </div>
                            </div>
                            <div className="card-body">
                                {trend === null ? (
                                    <div className="note info">
                                        <Info aria-hidden />
                                        <div>No findings have been raised yet.</div>
                                    </div>
                                ) : (
                                    <ChartBars
                                        data={trend}
                                        points={6}
                                        formatLabel={monthLabel}
                                        ariaLabel="Findings opened and closed per month over the last six months"
                                    />
                                )}
                            </div>
                        </div>

                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <ShieldCheck />
                                        </span>
                                        Open findings by management system
                                    </div>
                                    <div className="subtitle">Which system is carrying the compliance risk</div>
                                </div>
                            </div>
                            <div className="card-body">
                                {standardRows.length === 0 ? (
                                    <div className="note ok">
                                        <CircleCheck aria-hidden />
                                        <div>No open findings against any management system.</div>
                                    </div>
                                ) : (
                                    <DistributionBars rows={standardRows} />
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="stack">
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <TriangleAlert />
                                        </span>
                                        Open findings by severity
                                    </div>
                                    <div className="subtitle">Where the risk is concentrated right now</div>
                                </div>
                            </div>
                            <div className="card-body">
                                {severityRows.length > 0 && <DistributionBars rows={severityRows} />}

                                <div
                                    className={
                                        kpis.openFindings === 0
                                            ? 'note ok'
                                            : kpis.overdueFindings > 0
                                              ? 'note warn'
                                              : 'note info'
                                    }
                                    style={{ marginTop: severityRows.length > 0 ? 16 : 0 }}
                                >
                                    {kpis.openFindings === 0 ? (
                                        <CircleCheck aria-hidden />
                                    ) : kpis.overdueFindings > 0 ? (
                                        <TriangleAlert aria-hidden />
                                    ) : (
                                        <Info aria-hidden />
                                    )}
                                    <div>
                                        {kpis.openFindings === 0
                                            ? 'Nothing open — every finding raised here has been closed after verification.'
                                            : kpis.overdueFindings > 0
                                              ? `${kpis.overdueFindings} of the ${kpis.openFindings} open findings are past their due date. That is worth a written recommendation.`
                                              : 'Every open finding is still inside its due date.'}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <ScrollText />
                                        </span>
                                        Recent activity
                                    </div>
                                    <div className="subtitle">
                                        {feed.length === 0
                                            ? 'Nothing recorded in this workspace yet'
                                            : `The ${recentFeed.length} most recent events in this workspace`}
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                {recentFeed.length === 0 ? (
                                    <div className="note">
                                        <Info aria-hidden />
                                        <div>No recorded activity.</div>
                                    </div>
                                ) : (
                                    <div className="timeline">
                                        {recentFeed.map((item) => (
                                            <div className="tl-item" key={item.id}>
                                                <div className="tl-t">
                                                    {item.description}
                                                    {item.subject !== null && ` · ${item.subject}`}
                                                </div>
                                                <div className="tl-d">{item.causer ?? 'System'}</div>
                                                <div className="tl-m">{formatDateTime(item.at)}</div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* ── Findings ─────────────────────────────────────────────────────────────── */}
            <div
                role="tabpanel"
                id={panelId(TAB_IDS, 'findings')}
                aria-labelledby={tabId(TAB_IDS, 'findings')}
                hidden={tab !== 'findings'}
            >
                <TableShell count={findings.length} noun="finding">
                    {findings.length === 0 ? (
                        <EmptyPanel
                            inset
                            icon={TriangleAlert}
                            title="No findings raised"
                            description="This organization has not recorded a non-conformity yet. Nothing needs your review."
                        />
                    ) : (
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th style={{ width: 92 }}>ID</th>
                                    <th>Finding</th>
                                    <th style={{ width: 110 }}>Severity</th>
                                    <th style={{ width: 170 }}>Status</th>
                                    <th style={{ width: 150 }}>Owner</th>
                                    <th style={{ width: 120 }}>Due</th>
                                    <th style={{ width: 90 }}>Comments</th>
                                </tr>
                            </thead>
                            <tbody>
                                {findings.map((finding) => (
                                    <tr key={finding.id}>
                                        <td>
                                            <span className="cell-id">#{finding.id}</span>
                                        </td>
                                        <td>
                                            <Link
                                                className="cell-name"
                                                href={`/consultation/${organization.slug}/findings/${finding.id}`}
                                            >
                                                {finding.title}
                                            </Link>
                                            <div className="cell-role">
                                                {finding.department ?? 'No department'}
                                                {finding.managementSystem !== null &&
                                                    ` · ${finding.managementSystem}`}
                                            </div>
                                        </td>
                                        <td>
                                            <FindingSeverityBadge severity={finding.severity} />
                                        </td>
                                        <td>
                                            <FindingStatusBadge status={finding.status} />
                                        </td>
                                        <td>
                                            <span style={{ fontSize: 12.5 }}>{finding.owner ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span
                                                className="mono"
                                                style={{
                                                    fontSize: 12,
                                                    color: finding.isOverdue ? 'var(--danger-ink)' : undefined,
                                                    fontWeight: finding.isOverdue ? 700 : undefined,
                                                }}
                                            >
                                                {formatDate(finding.dueDate)}
                                            </span>
                                        </td>
                                        <td>
                                            <span
                                                className="mono inline-flex items-center gap-1.5"
                                                style={{ fontSize: 11.5, color: 'var(--muted)', fontWeight: 700 }}
                                            >
                                                <MessageSquare className="size-3.5" aria-hidden />
                                                {finding.commentsCount}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </TableShell>

                <div className="note info" style={{ marginTop: 14 }}>
                    <Info aria-hidden />
                    <div>
                        This list is read-only. Open a finding to join its discussion, or use the{' '}
                        <b>Recommendations</b> tab to leave org-level guidance against a management system.
                    </div>
                </div>
            </div>

            {/* ── Recommendations ──────────────────────────────────────────────────────── */}
            <div
                role="tabpanel"
                id={panelId(TAB_IDS, 'notes')}
                aria-labelledby={tabId(TAB_IDS, 'notes')}
                hidden={tab !== 'notes'}
            >
                <div className="grid-2">
                    <div className="stack">
                        {notes.length === 0 ? (
                            <EmptyPanel
                                icon={MessagesSquare}
                                title="No recommendations yet"
                                description="Anything you write here appears in the client’s own Consultation page, and their admin marks it acknowledged."
                            />
                        ) : (
                            notes.map((item) => (
                                <div className="card" key={item.id}>
                                    <div className="card-body">
                                        <div className="mb-2 flex flex-wrap items-center gap-2.5">
                                            <div
                                                style={{ fontSize: 14, fontWeight: 700, color: 'var(--ink)' }}
                                            >
                                                {item.title}
                                            </div>
                                            <span className="type-tag">
                                                {item.managementSystem ?? 'General'}
                                            </span>
                                            <span
                                                className={`status-pill ${item.status === 'acknowledged' ? 'st-active' : 'st-pending'}`}
                                                style={{ marginInlineStart: 'auto' }}
                                            >
                                                <span className="dot" aria-hidden />
                                                {item.status === 'acknowledged'
                                                    ? 'Acknowledged'
                                                    : 'Awaiting the client'}
                                            </span>
                                        </div>
                                        <div
                                            style={{
                                                fontSize: 12.5,
                                                color: 'var(--ink-soft)',
                                                lineHeight: 1.8,
                                                whiteSpace: 'pre-line',
                                            }}
                                        >
                                            {item.body}
                                        </div>
                                        <div
                                            className="mono"
                                            style={{ fontSize: 10.5, color: 'var(--muted)', marginTop: 10 }}
                                        >
                                            {item.author}
                                            {item.createdAt !== null && ` · ${formatDateTime(item.createdAt)}`}
                                            {item.acknowledgedBy !== null &&
                                                ` · acknowledged by ${item.acknowledgedBy}`}
                                        </div>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <MessagesSquare />
                                    </span>
                                    Leave a recommendation
                                </div>
                                <div className="subtitle">
                                    It appears on the client’s Consultation page, and their admin
                                    acknowledges it
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submitNote} noValidate>
                                <div className="form-field">
                                    <label htmlFor="note_title">
                                        Title <span className="req">*</span>
                                    </label>
                                    <input
                                        id="note_title"
                                        className={`form-input${note.errors.title ? ' error' : ''}`}
                                        placeholder="e.g. Tighten the calibration interval"
                                        value={note.data.title}
                                        onChange={(e) => note.setData('title', e.target.value)}
                                        aria-invalid={Boolean(note.errors.title)}
                                    />
                                    {note.errors.title && (
                                        <div className="field-error">{note.errors.title}</div>
                                    )}
                                </div>

                                <div className="form-field" style={{ marginTop: 14 }}>
                                    <label htmlFor="note_standard">Related management system</label>
                                    <select
                                        id="note_standard"
                                        className="form-select"
                                        value={note.data.management_system_id}
                                        onChange={(e) =>
                                            note.setData(
                                                'management_system_id',
                                                e.target.value ? Number(e.target.value) : '',
                                            )
                                        }
                                    >
                                        <option value="">No specific system</option>
                                        {standards.map((standard) => (
                                            <option key={standard.id} value={standard.id}>
                                                {standard.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="form-field" style={{ marginTop: 14 }}>
                                    <label htmlFor="note_body">
                                        Recommendation <span className="req">*</span>
                                    </label>
                                    <textarea
                                        id="note_body"
                                        rows={5}
                                        className={`form-textarea${note.errors.body ? ' error' : ''}`}
                                        placeholder="Name the clause, what you observed, the action you propose, and how it will be measured."
                                        value={note.data.body}
                                        onChange={(e) => note.setData('body', e.target.value)}
                                        aria-invalid={Boolean(note.errors.body)}
                                    />
                                    {note.errors.body ? (
                                        <div className="field-error">{note.errors.body}</div>
                                    ) : (
                                        <div className="field-hint">
                                            A useful recommendation names four things: the clause, what you
                                            saw, what to do, and how it will be measured.
                                        </div>
                                    )}
                                </div>

                                <button
                                    type="submit"
                                    className="btn-add"
                                    style={{ width: '100%', justifyContent: 'center', marginTop: 16 }}
                                    disabled={note.processing}
                                >
                                    <Send aria-hidden />
                                    {note.processing ? 'Sending…' : 'Send recommendation'}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </PlatformLayout>
    );
}
