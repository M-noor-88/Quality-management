import { Head, Link } from '@inertiajs/react';
import {
    BellRing,
    ClipboardList,
    Clock,
    Database,
    Search,
    SearchX,
    TriangleAlert,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { AppLayout } from '@/Layouts/AppLayout';
import { formatDate } from '@/lib/dates';
import type { DataEntryActivityItem, ScheduleState } from '@/types';

interface DataEntryIndexProps {
    activities: DataEntryActivityItem[];
}

const ALL_DEPARTMENTS = '__all__';

interface ActivityGroup {
    name: string;
    activities: DataEntryActivityItem[];
}

/** "Quality › Internal audit" — the activity's place in the structure, in one line. */
function contextOf(activity: DataEntryActivityItem): string {
    return [activity.departmentName, activity.processName].filter(Boolean).join(' › ');
}

/** The card's icon chip follows its schedule posture, so a grid reads in one sweep. */
const ICON_TONE: Record<ScheduleState | 'none', string> = {
    overdue: 'danger',
    due_soon: 'warn',
    on_track: 'ok',
    none: 'primary',
};

/**
 * The one pill a card may carry, in priority order: a closed activity says so first, then its
 * schedule posture, then "not started" for an unscheduled activity nobody has filled in yet. An
 * on-track scheduled activity states its next deadline rather than a redundant "on track".
 */
function statusPill(activity: DataEntryActivityItem): { tone: string; label: string } | null {
    if (activity.status === 'closed') {
        return { tone: 'st-inactive', label: 'Closed' };
    }
    if (activity.scheduleState === 'overdue') {
        return { tone: 'st-rejected', label: `Overdue since ${formatDate(activity.dueOn)}` };
    }
    if (activity.scheduleState === 'due_soon') {
        return { tone: 'st-pending', label: `Due ${formatDate(activity.dueOn)}` };
    }
    if (activity.scheduleState === 'on_track') {
        return { tone: 'st-info', label: `Next ${formatDate(activity.dueOn)}` };
    }
    if (activity.recordCount === 0) {
        return { tone: 'st-pending', label: 'Not started' };
    }

    return null;
}

function groupByManagementSystem(activities: DataEntryActivityItem[]): ActivityGroup[] {
    const order: string[] = [];
    const byName = new Map<string, DataEntryActivityItem[]>();

    for (const activity of activities) {
        const name = activity.managementSystemName ?? 'Other';
        if (!byName.has(name)) {
            byName.set(name, []);
            order.push(name);
        }
        byName.get(name)?.push(activity);
    }

    return order.map((name) => ({ name, activities: byName.get(name) ?? [] }));
}

/**
 * The data-entry home — `designs/21_data_entry.html` (archetype A + B: a `page-hero` and a KPI
 * band over a searchable `grid-3` of activity cards, not a table).
 *
 * Only activities in the user's departments appear — admins see all — which is the same scope
 * the controller enforces server-side. Search and the department chips filter the rows already
 * loaded; nothing here re-queries.
 *
 * The cards keep their grouping by management system, which the mockup's flat grid drops: an
 * ISO-literate reader looks for "the 9001 activities", and the grouping is free — the payload
 * already carries the system name per activity.
 */
export default function DataEntryIndex({ activities }: DataEntryIndexProps) {
    const [query, setQuery] = useState('');
    const [department, setDepartment] = useState<string>(ALL_DEPARTMENTS);

    const departments = useMemo(
        () =>
            [
                ...new Set(activities.map((activity) => activity.departmentName).filter(Boolean)),
            ].sort((a, b) => (a as string).localeCompare(b as string)) as string[],
        [activities],
    );

    const totals = useMemo(
        () => ({
            records: activities.reduce((sum, activity) => sum + activity.recordCount, 0),
            dueSoon: activities.filter((activity) => activity.scheduleState === 'due_soon').length,
            overdue: activities.filter((activity) => activity.scheduleState === 'overdue').length,
            systems: new Set(activities.map((activity) => activity.managementSystemName ?? 'Other'))
                .size,
        }),
        [activities],
    );

    const visible = useMemo(() => {
        const needle = query.trim().toLowerCase();

        return activities.filter((activity) => {
            if (department !== ALL_DEPARTMENTS && activity.departmentName !== department) {
                return false;
            }
            if (needle === '') {
                return true;
            }

            return [
                activity.name,
                activity.code,
                activity.processName,
                activity.departmentName,
                activity.managementSystemName,
            ]
                .filter(Boolean)
                .some((value) => (value as string).toLowerCase().includes(needle));
        });
    }, [activities, department, query]);

    const groups = groupByManagementSystem(visible);
    const filtering = query.trim() !== '' || department !== ALL_DEPARTMENTS;

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Data Entry' }]}
            search={{
                placeholder: 'Search activities by name or process…',
                value: query,
                onChange: setQuery,
            }}
        >
            <Head title="Data Entry" />

            <div className="page-hero fade-up">
                <div className="page-hero-date">
                    {activities.length} activit{activities.length === 1 ? 'y' : 'ies'} ·{' '}
                    {totals.systems} management system{totals.systems === 1 ? '' : 's'}
                </div>
                <div className="page-hero-greet">
                    Data <span className="name">entry</span>
                </div>
                <div className="page-hero-sub">
                    Record what has actually been done against your quality-system activities and
                    attach the evidence. You only see activities in your departments, and what you
                    enter feeds the findings, dashboards and reports straight away.
                </div>
            </div>

            {activities.length === 0 ? (
                <EmptyPanel
                    icon={ClipboardList}
                    title="Nothing to fill in yet"
                    description="Activities you can record data against will appear here once an admin has set them up for your departments."
                />
            ) : (
                <>
                    <div className="kpi-grid">
                        <KpiCard
                            label="ACTIVITIES"
                            value={activities.length}
                            sub="Available to you right now"
                            icon={ClipboardList}
                            tone="primary"
                        />
                        <KpiCard
                            label="RECORDS"
                            value={totals.records}
                            sub="Entered against these activities"
                            icon={Database}
                            tone="info"
                            modifier="highlight"
                        />
                        <KpiCard
                            label="DUE SOON"
                            value={totals.dueSoon}
                            sub="Inside their reminder window"
                            icon={Clock}
                            tone="warn"
                        />
                        <KpiCard
                            label="OVERDUE"
                            value={totals.overdue}
                            sub="Past the deadline with no record"
                            icon={TriangleAlert}
                            tone="warn"
                            modifier={totals.overdue > 0 ? 'urgent' : undefined}
                        />
                    </div>

                    <div className="note info" style={{ marginBottom: 16 }}>
                        <BellRing aria-hidden />
                        <div>
                            A scheduled activity is due again on its own cadence — monthly,
                            quarterly and so on — and QMS reminds its department a few days before
                            each deadline. Due and overdue dates below are worked out live from the
                            last record entered, so filling one in clears the pill. An admin sets
                            the cadence under Structure.
                        </div>
                    </div>

                    <div className="filter-toolbar">
                        <div className="search-box">
                            <Search aria-hidden />
                            <input
                                type="search"
                                value={query}
                                placeholder="Search activities by name or process…"
                                aria-label="Search activities by name or process"
                                onChange={(event) => setQuery(event.target.value)}
                            />
                        </div>

                        {departments.length > 1 && (
                            <div
                                className="chip-row"
                                role="group"
                                aria-label="Filter by department"
                            >
                                <button
                                    type="button"
                                    className={`chip${department === ALL_DEPARTMENTS ? ' active' : ''}`}
                                    aria-pressed={department === ALL_DEPARTMENTS}
                                    onClick={() => setDepartment(ALL_DEPARTMENTS)}
                                >
                                    All departments
                                </button>
                                {departments.map((name) => (
                                    <button
                                        type="button"
                                        key={name}
                                        className={`chip${department === name ? ' active' : ''}`}
                                        aria-pressed={department === name}
                                        onClick={() => setDepartment(name)}
                                    >
                                        {name}
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div
                        className="table-head-bar"
                        style={{ background: 'transparent', border: 'none', padding: '0 4px 10px' }}
                    >
                        <div className="table-head-count">
                            <strong>{visible.length}</strong> activit
                            {visible.length === 1 ? 'y' : 'ies'}
                            {filtering ? ' matching' : ''}
                        </div>
                    </div>

                    {visible.length === 0 ? (
                        <EmptyPanel
                            icon={SearchX}
                            title="No activity matches"
                            description="Try a different name, or set the department filter back to all departments."
                        />
                    ) : (
                        <div className="stack">
                            {groups.map((group) => (
                                <section key={group.name}>
                                    <div
                                        style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            gap: 10,
                                            marginBottom: 12,
                                        }}
                                    >
                                        <span className="il" style={{ marginBottom: 0 }}>
                                            {group.name}
                                        </span>
                                        <span
                                            className="mono"
                                            style={{
                                                fontSize: 11,
                                                fontWeight: 700,
                                                color: 'var(--muted)',
                                            }}
                                        >
                                            {group.activities.length}
                                        </span>
                                        <span
                                            style={{
                                                height: 1,
                                                flex: 1,
                                                background: 'var(--line-soft)',
                                            }}
                                            aria-hidden
                                        />
                                    </div>

                                    <div className="grid-3">
                                        {group.activities.map((activity) => {
                                            const pill = statusPill(activity);

                                            return (
                                                <Link
                                                    className="quick-card"
                                                    key={activity.id}
                                                    href={`/data-entry/activities/${activity.id}`}
                                                >
                                                    <div
                                                        style={{
                                                            display: 'flex',
                                                            alignItems: 'flex-start',
                                                            justifyContent: 'space-between',
                                                            gap: 10,
                                                        }}
                                                    >
                                                        <div
                                                            className={`sq-ic ${ICON_TONE[activity.scheduleState ?? 'none']}`}
                                                            aria-hidden
                                                        >
                                                            <ClipboardList />
                                                        </div>
                                                        {pill !== null && (
                                                            <span
                                                                className={`status-pill ${pill.tone}`}
                                                            >
                                                                <span className="dot" aria-hidden />
                                                                {pill.label}
                                                            </span>
                                                        )}
                                                    </div>

                                                    <div className="qt">{activity.name}</div>
                                                    <div className="qs">
                                                        {contextOf(activity) ||
                                                            'Not placed under a process yet'}
                                                    </div>

                                                    <div
                                                        style={{
                                                            display: 'flex',
                                                            flexWrap: 'wrap',
                                                            gap: 12,
                                                            marginTop: 10,
                                                            paddingTop: 10,
                                                            borderTop: '1px solid var(--line-soft)',
                                                        }}
                                                    >
                                                        <span className="lr-meta">
                                                            {activity.code}
                                                        </span>
                                                        <span className="lr-meta">
                                                            {activity.fieldCount} field
                                                            {activity.fieldCount === 1 ? '' : 's'}
                                                        </span>
                                                        <span className="lr-meta">
                                                            {activity.recordCount} record
                                                            {activity.recordCount === 1 ? '' : 's'}
                                                        </span>
                                                    </div>
                                                </Link>
                                            );
                                        })}
                                    </div>
                                </section>
                            ))}
                        </div>
                    )}
                </>
            )}
        </AppLayout>
    );
}
