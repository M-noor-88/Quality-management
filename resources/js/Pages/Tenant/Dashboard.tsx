import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    CalendarClock,
    CircleAlert,
    CircleCheckBig,
    ClipboardList,
    Clock,
    Gauge,
    ListChecks,
    Plus,
    ShieldCheck,
    TriangleAlert,
    Workflow,
    type LucideIcon,
} from 'lucide-react';

import { DistributionBars, type DistributionRow } from '@/Components/data/DistributionBars';
import { KpiCard } from '@/Components/data/KpiCard';
import { PinnedWidgets } from '@/Components/overview/PinnedWidgets';
import { useLivePoll } from '@/hooks/useLivePoll';
import { AppLayout } from '@/Layouts/AppLayout';
import { formatDate, today } from '@/lib/dates';
import type { ChartData, DashboardPayload, OverviewPayload, SharedProps, TenantUser } from '@/types';

interface DashboardProps {
    overview: OverviewPayload;
    pinned: DashboardPayload | null;
    canEdit: boolean;
}

/** Refresh the curated overview (KPIs + focus + schedule + severity) in place. */
const LIVE_PROPS = ['overview'];

/**
 * Severity → bar colour. Keyed by the server's own `FindingSeverity::label()` output, so a
 * label the backend adds later simply falls through to the neutral primary fill rather than
 * being mis-coloured.
 */
const SEVERITY_TONE: Record<string, DistributionRow['tone']> = {
    Major: 'danger',
    Minor: 'warn',
};

/** The SLA the backend enforces for a Major finding (`FindingSeverity::slaDays()`). */
const MAJOR_SLA_DAYS = 30;

function can(user: TenantUser | null, permission: string): boolean {
    return user !== null && (user.isAdmin || user.permissions.includes(permission));
}

/** One tile of the "Your work" band — a personal count with a plain-language explanation. */
function WorkCard({
    icon: Icon,
    tone,
    count,
    label,
    sub,
    href,
}: {
    icon: LucideIcon;
    tone: 'primary' | 'warn' | 'ok';
    count: number;
    label: string;
    sub: string;
    href?: string;
}) {
    const body = (
        <>
            <div className={`sq-ic ${tone}`} aria-hidden>
                <Icon />
            </div>
            <div className="qt">
                <span className="num" style={{ fontSize: 20 }}>
                    {count}
                </span>{' '}
                {label}
            </div>
            <div className="qs">{sub}</div>
        </>
    );

    if (href === undefined) {
        return <div className="quick-card">{body}</div>;
    }

    return (
        <Link className="quick-card" href={href}>
            {body}
        </Link>
    );
}

/**
 * The organization home — `designs/13_ws_dashboard.html` (archetype A).
 *
 * A soft `page-hero`, the operational KPI band, then **personal before organisational**: what
 * is on the reader's own plate, and only then the org-wide compliance picture. Everything is
 * department-scoped by `OverviewMetrics`, so a department manager's home reflects their
 * departments only.
 *
 * Deliberately narrow: this dashboard answers "what needs me, and where is the risk". The
 * findings trend and the per-standard breakdown live on Analytics and on boards the user
 * builds themselves; the audit feed lives on the Audit Log. Only the severity breakdown stays,
 * because "where is the risk concentrated right now" is a question the home page has to answer.
 */
export default function Dashboard({ overview, pinned, canEdit }: DashboardProps) {
    const user = usePage<SharedProps>().props.auth.user;
    const { kpis, focus, schedule, severity } = overview;

    useLivePoll(LIVE_PROPS, 45000);

    const canEnterData = can(user, 'add');
    const canViewFindings = can(user, 'view');
    const isAdmin = user?.isAdmin ?? false;

    const findingsHref = canViewFindings ? '/findings' : undefined;
    const tasksHref = canEnterData ? '/tasks' : undefined;

    const severityRows = distributionRows(severity);
    const majorOpen = severityRows.find((row) => row.label === 'Major')?.count ?? 0;
    const scheduleTotal = schedule.overdue + schedule.dueSoon + schedule.onTrack;

    const complianceCard = scheduleTotal > 0 && (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <CalendarClock />
                        </span>
                        Compliance schedule
                    </div>
                    <div className="subtitle">
                        Recurring activities with a reminder, and when each is next due
                    </div>
                </div>
                {isAdmin && (
                    <Link className="toolbar-btn" href="/settings/structure">
                        <Workflow aria-hidden /> Set reminders
                    </Link>
                )}
            </div>
            <div className="card-body">
                <div
                    className="kpi-grid"
                    style={{ gridTemplateColumns: 'repeat(3, minmax(0,1fr))', marginBottom: 14 }}
                >
                    <KpiCard
                        label="OVERDUE"
                        value={schedule.overdue}
                        sub="Past their due date"
                        icon={TriangleAlert}
                        tone="warn"
                        modifier={schedule.overdue > 0 ? 'urgent' : undefined}
                    />
                    <KpiCard
                        label="DUE SOON"
                        value={schedule.dueSoon}
                        sub="Coming up shortly"
                        icon={Clock}
                        tone="primary"
                    />
                    <KpiCard
                        label="ON TRACK"
                        value={schedule.onTrack}
                        sub="Comfortably within the window"
                        icon={CircleCheckBig}
                        tone="success"
                        modifier="highlight"
                    />
                </div>

                {schedule.items.length === 0 ? (
                    <div className="note ok">
                        <CircleCheckBig aria-hidden />
                        <div>Every scheduled activity is on track — nothing is due or overdue.</div>
                    </div>
                ) : (
                    schedule.items.map((item) => {
                        const overdue = item.state === 'overdue';
                        const rowBody = (
                            <>
                                <div className={`sq-ic ${overdue ? 'danger' : 'warn'}`} aria-hidden>
                                    <ClipboardList />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">{item.name}</div>
                                    <div className="lr-sub">{item.department ?? 'No department'}</div>
                                </div>
                                <span className="lr-meta">{formatDate(item.dueOn)}</span>
                                <span
                                    className={`status-pill ${overdue ? 'st-rejected' : 'st-pending'}`}
                                >
                                    <span className="dot" aria-hidden />
                                    {overdue ? 'Overdue' : 'Due soon'}
                                </span>
                            </>
                        );

                        return canEnterData ? (
                            <Link
                                className="list-link"
                                href={`/data-entry/activities/${item.activityId}`}
                                key={item.activityId}
                            >
                                {rowBody}
                            </Link>
                        ) : (
                            <div className="list-link" key={item.activityId}>
                                {rowBody}
                            </div>
                        );
                    })
                )}
            </div>
        </div>
    );

    const severityCard = severity !== null && (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <CircleAlert />
                        </span>
                        Open findings by severity
                    </div>
                    <div className="subtitle">Where the risk sits in the quality system right now</div>
                </div>
            </div>
            <div className="card-body">
                {severityRows.length === 0 ? (
                    <div className="note ok">
                        <CircleCheckBig aria-hidden />
                        <div>No open findings. Every non-conformity raised so far has been closed.</div>
                    </div>
                ) : (
                    <>
                        <DistributionBars rows={severityRows} />
                        {majorOpen > 0 && (
                            <div className="note warn" style={{ marginTop: 14 }}>
                                <TriangleAlert aria-hidden />
                                <div>
                                    {majorOpen} major finding{majorOpen === 1 ? '' : 's'} open. A major
                                    finding is due {MAJOR_SLA_DAYS} days after it is raised, so these
                                    set the pace for the whole closure loop.
                                </div>
                            </div>
                        )}
                    </>
                )}
            </div>
        </div>
    );

    const { structure } = overview;
    const structureBuilt =
        structure.standards.length + structure.departments + structure.processes + structure.activities > 0;

    const structureCard = (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <Activity />
                        </span>
                        Your quality system
                    </div>
                    <div className="subtitle">
                        {isAdmin
                            ? 'The structure live right now, across every department'
                            : 'The structure live right now, in your departments'}
                    </div>
                </div>
                {isAdmin && (
                    <Link className="toolbar-btn" href="/settings/structure">
                        Structure
                    </Link>
                )}
            </div>
            <div className="card-body">
                {structureBuilt ? (
                    <div className="info-grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
                        <div className="info-item">
                            <div className="il">Standard</div>
                            <div className="iv">{standardLabel(structure.standards)}</div>
                        </div>
                        <div className="info-item">
                            <div className="il">Departments</div>
                            <div className="iv mono">{structure.departments}</div>
                        </div>
                        <div className="info-item">
                            <div className="il">Processes</div>
                            <div className="iv mono">{structure.processes}</div>
                        </div>
                        <div className="info-item">
                            <div className="il">Activities</div>
                            <div className="iv mono">{structure.activities}</div>
                        </div>
                        <div className="info-item">
                            <div className="il">Fields</div>
                            <div className="iv mono">{structure.fields}</div>
                        </div>
                        <div className="info-item">
                            <div className="il">Users</div>
                            <div className="iv mono">{structure.users}</div>
                        </div>
                    </div>
                ) : (
                    <div className="note info">
                        <Workflow aria-hidden />
                        <div>
                            Nothing is built here yet.{' '}
                            {isAdmin
                                ? 'The setup wizard walks through it: activate a standard, add departments, then processes, activities and their fields.'
                                : 'An admin builds the standard, departments, processes and activities before there is anything to record against.'}
                        </div>
                    </div>
                )}
            </div>
        </div>
    );

    const accessCard = (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <ShieldCheck />
                        </span>
                        Your access
                    </div>
                    <div className="subtitle">
                        What this account can see and do — everything above is filtered by it
                    </div>
                </div>
            </div>
            <div className="card-body">
                <div className="info-grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
                    <div className="info-item">
                        <div className="il">Role</div>
                        <div className="iv">{user?.roleLabel ?? '—'}</div>
                    </div>
                    <div className="info-item">
                        <div className="il">Scope</div>
                        <div className="iv">
                            {isAdmin
                                ? 'All departments'
                                : (user?.departmentIds.length ?? 0) > 0
                                  ? `${user?.departmentIds.length} department${(user?.departmentIds.length ?? 0) === 1 ? '' : 's'}`
                                  : 'No departments yet'}
                        </div>
                    </div>
                </div>

                {(user?.permissions.length ?? 0) > 0 && (
                    <>
                        <div className="il" style={{ margin: '18px 0 8px' }}>
                            Permissions
                        </div>
                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                            {user?.permissions.map((permission) => (
                                <span className="tag" key={permission}>
                                    {permission.replaceAll('_', ' ')}
                                </span>
                            ))}
                        </div>
                    </>
                )}
            </div>
        </div>
    );

    // The operational row pairs the schedule with the severity breakdown. If the viewer is missing
    // one of them, the other takes the full width rather than sitting in a half column beside a gap.
    const operationalRow =
        complianceCard !== false && severityCard !== false ? (
            <div className="grid-2" style={{ marginTop: 16 }}>
                <div className="stack">{complianceCard}</div>
                <div className="stack">{severityCard}</div>
            </div>
        ) : (
            <div className="stack" style={{ marginTop: 16 }}>
                {complianceCard}
                {severityCard}
            </div>
        );

    return (
        <AppLayout breadcrumbs={[{ label: 'Dashboard' }]}>
            <Head title="Dashboard" />

            <div className="page-hero fade-up">
                <div className="page-hero-date">
                    <span className="live-dot" aria-hidden />
                    Live data · <span className="mono">{today()}</span> · {kpis.activeActivities} active
                    activit{kpis.activeActivities === 1 ? 'y' : 'ies'}
                </div>
                <div className="page-hero-greet">
                    Welcome back, <span className="name">{user?.name ?? 'there'}</span>
                </div>
                <div className="page-hero-sub">
                    Your quality system at a glance: findings, tasks and the compliance schedule. This
                    home is fixed — build your own views under Dashboards.
                </div>
                <div style={{ display: 'flex', gap: 10, flexWrap: 'wrap' }}>
                    {canEnterData && (
                        <Link className="btn-add" href="/data-entry">
                            <Plus aria-hidden /> Record activity data
                        </Link>
                    )}
                    {canViewFindings && (
                        <Link className="toolbar-btn" href="/findings">
                            <TriangleAlert aria-hidden /> Go to findings
                        </Link>
                    )}
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="OPEN FINDINGS"
                    value={kpis.openFindings}
                    sub="Still working through the closure loop"
                    icon={CircleAlert}
                    tone="primary"
                    href={findingsHref}
                />
                <KpiCard
                    label="OVERDUE"
                    value={kpis.overdueFindings}
                    sub="Past the due date their severity set"
                    icon={CalendarClock}
                    tone="warn"
                    modifier={kpis.overdueFindings > 0 ? 'urgent' : undefined}
                    href={findingsHref}
                />
                <KpiCard
                    label="CLOSED"
                    value={kpis.closedFindings}
                    sub="Verified and closed for good"
                    icon={CircleCheckBig}
                    tone="success"
                    modifier="highlight"
                    href={findingsHref}
                />
                <KpiCard
                    label="CLOSURE RATE"
                    value={kpis.closureRate}
                    percent
                    sub="Of every finding ever raised here"
                    icon={Gauge}
                    tone="info"
                />
            </div>

            <div className="card" style={{ marginTop: 16 }}>
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <ListChecks />
                            </span>
                            Your work
                        </div>
                        <div className="subtitle">
                            Assigned to you personally — not the whole organization
                        </div>
                    </div>
                    {tasksHref !== undefined && (
                        <Link className="toolbar-btn" href={tasksHref}>
                            All my tasks
                        </Link>
                    )}
                </div>
                <div className="card-body">
                    <div className="grid-3">
                        <WorkCard
                            icon={TriangleAlert}
                            tone="warn"
                            count={focus.myOpenFindings}
                            label={`open finding${focus.myOpenFindings === 1 ? '' : 's'} you own`}
                            sub="You are responsible for closing these"
                            href={findingsHref}
                        />
                        <WorkCard
                            icon={ListChecks}
                            tone="primary"
                            count={focus.myPendingTasks}
                            label={`task${focus.myPendingTasks === 1 ? '' : 's'} in progress`}
                            sub="Mostly raised automatically by corrective actions"
                            href={tasksHref}
                        />
                        <WorkCard
                            icon={Clock}
                            tone={focus.myOverdueTasks > 0 ? 'warn' : 'ok'}
                            count={focus.myOverdueTasks}
                            label={`overdue task${focus.myOverdueTasks === 1 ? '' : 's'}`}
                            sub={
                                focus.myOverdueTasks > 0
                                    ? 'Past their due date — clear these first'
                                    : 'Nothing of yours is late. Keep it that way'
                            }
                            href={tasksHref}
                        />
                    </div>
                </div>
            </div>

            {operationalRow}

            {/* The two reference cards close the page as a matched pair: `.grid-2.even` splits them
                in half (and collapses to one column under 1100px), and stretching them makes both
                end on the same line. Stacking them in one column instead left the whole opposite
                half of the page empty, which is what this replaces. */}
            <div className="grid-2 even" style={{ marginTop: 16, alignItems: 'stretch' }}>
                {structureCard}
                {accessCard}
            </div>

            {pinned && <PinnedWidgets dashboard={pinned} canEdit={canEdit} />}
        </AppLayout>
    );
}

/**
 * The `STANDARD` cell. Most clients run one management system, so it reads as the code itself;
 * an integrated system names the first and counts the rest rather than overflowing the cell.
 */
function standardLabel(standards: string[]): string {
    if (standards.length === 0) {
        return 'None activated';
    }

    return standards.length === 1 ? standards[0] : `${standards[0]} +${standards.length - 1}`;
}

interface SeverityRow extends DistributionRow {
    /** Kept alongside the display string so the SLA note can read the Major count back. */
    count: number;
}

/**
 * The severity pie the server already returns, re-read as labelled bars. `.bar` costs no
 * JavaScript, themes with the palette and stays legible at three slices — which a pie chart
 * of three slices does not.
 */
function distributionRows(severity: ChartData | null): SeverityRow[] {
    if (severity === null || severity.type !== 'pie') {
        return [];
    }

    const total = severity.values.reduce((sum, value) => sum + value, 0);

    return severity.labels.map((label, index) => {
        const count = severity.values[index] ?? 0;

        return {
            label,
            count,
            meta: `${count} · ${total > 0 ? Math.round((count / total) * 100) : 0}%`,
            percent: total > 0 ? (count / total) * 100 : 0,
            tone: SEVERITY_TONE[label],
        };
    });
}
