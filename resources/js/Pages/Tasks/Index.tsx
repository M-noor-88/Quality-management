import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Bell,
    CalendarClock,
    CheckCheck,
    CircleCheckBig,
    Clock,
    Info,
    LayoutGrid,
    ListChecks,
    Rows3,
    TriangleAlert,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { RevealList } from '@/Components/data/RevealList';
import { TableShell } from '@/Components/data/TableShell';
import { TaskPriorityBadge } from '@/Components/tasks/TaskPriorityBadge';
import { TaskStatusBadge } from '@/Components/tasks/TaskStatusBadge';
import { SegmentedTabs, panelId, tabId } from '@/Components/ui/SegmentedTabs';
import { useLivePoll } from '@/hooks/useLivePoll';
import { AppLayout } from '@/Layouts/AppLayout';
import { formatDate, formatDateTime, today } from '@/lib/dates';
import type { NotificationItem, SharedProps, TaskKpis, TaskRow } from '@/types';

interface TasksIndexProps {
    tasks: TaskRow[];
    kpis: TaskKpis;
}

type TabValue = 'open' | 'done' | 'all';
type ViewMode = 'table' | 'cards';

/** Keep the queue, its KPIs and the notification digest current (partial reload, paused when hidden). */
const LIVE_PROPS = ['tasks', 'kpis', 'notifications'];

const TABS_ID = 'tasks';

/** The reader's choice of view, remembered the way the palette is. */
const VIEW_KEY = 'qms-tasks-view';

/** The notification kinds this queue can receive, tinted by what they mean. */
const NOTIFICATION_TONE: Record<string, string> = {
    finding_assigned: 'danger',
    corrective_action_assigned: 'warn',
    finding_closed: 'ok',
};

const DUE = { fontSize: 12 } as const;
const DUE_LATE = { fontSize: 12, color: 'var(--danger-ink)', fontWeight: 700 } as const;

function storedView(): ViewMode {
    if (typeof window === 'undefined') {
        return 'table';
    }

    return window.localStorage.getItem(VIEW_KEY) === 'cards' ? 'cards' : 'table';
}

/**
 * "My tasks" — `designs/25_tasks.html`. A personal work queue: everyone, including admins, sees
 * only the tasks assigned to them, and only the assignee (or an admin) can complete one.
 *
 * Tasks are never created by hand. Raising a finding generates one for its owner, and so does
 * assigning a corrective action — which is why the queue sits beside the notification digest that
 * announced them.
 *
 * The queue reads as a **table** by default and as **cards** on request. The table drops status
 * and priority into the task cell so four columns fit the half-width column without scrolling
 * sideways; the card view spends that room on the task's description instead, which the table has
 * nowhere to put.
 */
export default function TasksIndex({ tasks, kpis }: TasksIndexProps) {
    const notifications = usePage<SharedProps>().props.notifications ?? null;
    const unread = notifications?.unread ?? 0;
    const feed = notifications?.items ?? [];

    useLivePoll(LIVE_PROPS, 60000);

    const [tab, setTab] = useState<TabValue>('open');
    const [view, setView] = useState<ViewMode>(storedView);

    function chooseView(next: ViewMode) {
        setView(next);
        window.localStorage.setItem(VIEW_KEY, next);
    }

    /** Distinct findings behind the queue — the work these tasks are actually closing. */
    const sources = useMemo(
        () =>
            new Set(tasks.filter((task) => task.findingId !== null).map((task) => task.findingId))
                .size,
        [tasks],
    );

    const rows = useMemo(() => {
        if (tab === 'all') {
            return tasks;
        }

        return tasks.filter((task) =>
            tab === 'done' ? task.status === 'done' : task.status !== 'done',
        );
    }, [tasks, tab]);

    function complete(task: TaskRow) {
        router.post(`/tasks/${task.id}/complete`, {}, { preserveScroll: true });
    }

    function open(item: NotificationItem) {
        if (item.readAt === null) {
            router.post(`/notifications/${item.id}/read`, {}, { preserveScroll: true });
        }
        if (item.data.url !== undefined) {
            router.visit(item.data.url);
        }
    }

    const emptyTab = (
        <EmptyPanel
            inset={view === 'table'}
            icon={CircleCheckBig}
            title="Nothing in this tab"
            description="Switch to All to see the rest of your queue."
            action={
                <button type="button" className="btn-add" onClick={() => setTab('all')}>
                    Show all tasks
                </button>
            }
        />
    );

    return (
        <AppLayout breadcrumbs={[{ label: 'Tasks' }]}>
            <Head title="My tasks" />

            <div className="page-hero fade-up">
                <div className="page-hero-date">
                    <span className="live-dot" aria-hidden /> Assigned to you ·{' '}
                    <span className="mono">{today()}</span>
                </div>
                <div className="page-hero-greet">My tasks</div>
                <div className="page-hero-sub">
                    Every task here was generated by a finding or a corrective action. A finding
                    does not close until its actions are done and their effectiveness is verified.
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="OPEN"
                    value={kpis.pending}
                    sub="Waiting on you"
                    icon={Clock}
                    tone="primary"
                    modifier="highlight"
                />
                <KpiCard
                    label="OVERDUE"
                    value={kpis.overdue}
                    sub="Past their due date"
                    icon={CalendarClock}
                    tone="warn"
                    modifier={kpis.overdue > 0 ? 'urgent' : undefined}
                />
                <KpiCard
                    label="DONE"
                    value={kpis.done}
                    sub="Completed and stamped with your name"
                    icon={CircleCheckBig}
                    tone="success"
                />
                <KpiCard
                    label="SOURCES"
                    value={sources}
                    sub="Findings behind your queue"
                    icon={TriangleAlert}
                    tone="info"
                    href="/findings"
                />
            </div>

            <div className="tabs-row">
                <SegmentedTabs
                    idBase={TABS_ID}
                    ariaLabel="Filter tasks"
                    className="mb-0"
                    value={tab}
                    onChange={(value) => setTab(value as TabValue)}
                    sharedPanelId={panelId(TABS_ID, 'queue')}
                    tabs={[
                        { value: 'open', label: 'Open', icon: Clock, count: kpis.pending },
                        { value: 'done', label: 'Done', icon: CircleCheckBig, count: kpis.done },
                        { value: 'all', label: 'All', icon: ListChecks },
                    ]}
                />

                <div className="chip-row" role="group" aria-label="Queue view">
                    <button
                        type="button"
                        className={`toolbar-btn${view === 'table' ? ' on' : ''}`}
                        aria-pressed={view === 'table'}
                        onClick={() => chooseView('table')}
                    >
                        <Rows3 aria-hidden /> Table
                    </button>
                    <button
                        type="button"
                        className={`toolbar-btn${view === 'cards' ? ' on' : ''}`}
                        aria-pressed={view === 'cards'}
                        onClick={() => chooseView('cards')}
                    >
                        <LayoutGrid aria-hidden /> Cards
                    </button>
                </div>
            </div>

            <div className="grid-2">
                <div
                    id={panelId(TABS_ID, 'queue')}
                    role="tabpanel"
                    aria-labelledby={tabId(TABS_ID, tab)}
                >
                    {tasks.length === 0 ? (
                        <EmptyPanel
                            icon={ListChecks}
                            title="Nothing assigned to you"
                            description="When a finding or a corrective action is assigned to you, its task appears here and you are notified."
                        />
                    ) : view === 'cards' ? (
                        rows.length === 0 ? (
                            emptyTab
                        ) : (
                            <div className="stack">
                                {rows.map((task) => (
                                    <div className="card" key={task.id} style={{ marginBottom: 0 }}>
                                        <div className="card-body" style={{ padding: 16 }}>
                                            <div
                                                className="chip-row"
                                                style={{ alignItems: 'center', marginBottom: 10 }}
                                            >
                                                <span className="cell-id">#{task.id}</span>
                                                <TaskStatusBadge status={task.status} />
                                                <TaskPriorityBadge priority={task.priority} />
                                                <span style={{ marginInlineStart: 'auto' }}>
                                                    <TaskDue task={task} />
                                                </span>
                                            </div>

                                            <div
                                                style={{
                                                    fontSize: 13.5,
                                                    fontWeight: 700,
                                                    color: 'var(--ink)',
                                                    lineHeight: 1.45,
                                                }}
                                            >
                                                {task.title}
                                            </div>

                                            {task.description !== null &&
                                                task.description.trim() !== '' && (
                                                    <div
                                                        style={{
                                                            marginTop: 6,
                                                            fontSize: 12.5,
                                                            color: 'var(--ink-soft)',
                                                            lineHeight: 1.8,
                                                            whiteSpace: 'pre-line',
                                                        }}
                                                    >
                                                        {task.description}
                                                    </div>
                                                )}

                                            <div
                                                className="chip-row"
                                                style={{ alignItems: 'center', marginTop: 12 }}
                                            >
                                                <TaskSource task={task} />
                                                <span style={{ marginInlineStart: 'auto' }}>
                                                    <TaskAction task={task} onComplete={complete} />
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )
                    ) : (
                        <TableShell count={rows.length} noun="task">
                            {rows.length === 0 ? (
                                emptyTab
                            ) : (
                                <table className="data-table">
                                    <thead>
                                        <tr>
                                            <th style={{ width: 70 }}>ID</th>
                                            <th>Task</th>
                                            <th style={{ width: 108 }}>Due</th>
                                            <th style={{ width: 132 }}>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {rows.map((task) => (
                                            <tr key={task.id}>
                                                <td>
                                                    <span className="cell-id">#{task.id}</span>
                                                </td>
                                                <td>
                                                    <div className="cell-name wrap">
                                                        {task.title}
                                                    </div>
                                                    <div
                                                        className="chip-row"
                                                        style={{
                                                            alignItems: 'center',
                                                            marginTop: 6,
                                                        }}
                                                    >
                                                        <TaskStatusBadge status={task.status} />
                                                        <TaskPriorityBadge
                                                            priority={task.priority}
                                                        />
                                                        <TaskSource task={task} />
                                                    </div>
                                                </td>
                                                <td>
                                                    <TaskDue task={task} />
                                                </td>
                                                <td>
                                                    <TaskAction task={task} onComplete={complete} />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </TableShell>
                    )}
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Bell />
                                    </span>
                                    Notifications
                                </div>
                                <div className="subtitle">
                                    {unread === 0
                                        ? 'The latest ten — everything here has been read'
                                        : `${unread} unread of the latest ten · in-app only, no email in this phase`}
                                </div>
                            </div>
                            {unread > 0 && (
                                <button
                                    type="button"
                                    className="toolbar-btn"
                                    onClick={() =>
                                        router.post(
                                            '/notifications/read-all',
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <CheckCheck aria-hidden /> Mark all read
                                </button>
                            )}
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            {feed.length === 0 ? (
                                <div className="note">
                                    <Bell aria-hidden />
                                    <div>
                                        No notifications yet. Assignments and closures land here as
                                        they happen.
                                    </div>
                                </div>
                            ) : (
                                <RevealList
                                    items={feed}
                                    noun="notifications"
                                    regionLabel="All notifications"
                                    maxHeight={320}
                                >
                                    {(item) => (
                                        <button
                                            type="button"
                                            className="list-link"
                                            key={item.id}
                                            onClick={() => open(item)}
                                        >
                                            <span
                                                className={`sq-ic ${NOTIFICATION_TONE[item.data.type] ?? 'primary'}`}
                                                aria-hidden
                                            >
                                                <Bell />
                                            </span>
                                            <span className="lr-main">
                                                <span className="lr-title">
                                                    {item.data.message}
                                                </span>
                                                <span className="lr-sub">
                                                    {item.readAt === null ? 'Unread' : 'Read'}
                                                    {item.createdAt === null
                                                        ? ''
                                                        : ` · ${formatDateTime(item.createdAt)}`}
                                                </span>
                                            </span>
                                        </button>
                                    )}
                                </RevealList>
                            )}
                        </div>
                    </div>

                    <div className="note info">
                        <Info aria-hidden />
                        <div>
                            A task is created automatically when a finding is raised and again when
                            a corrective action is assigned, and its owner is notified the moment it
                            happens — so nothing is left without someone following it up.
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

/** The due date, red once the server says the task is late. */
function TaskDue({ task }: { task: TaskRow }) {
    if (task.dueDate === null) {
        return (
            <span className="mono" style={{ fontSize: 12, color: 'var(--muted)' }}>
                —
            </span>
        );
    }

    return (
        <span
            className="mono"
            style={task.isOverdue ? DUE_LATE : DUE}
            title={task.isOverdue ? 'Past its due date' : undefined}
        >
            {formatDate(task.dueDate)}
        </span>
    );
}

/** What generated the task — a deep link back to the finding, when there is one. */
function TaskSource({ task }: { task: TaskRow }) {
    return (
        <span className="cell-role" style={{ marginTop: 0 }}>
            {task.findingId === null ? (
                'Standalone task'
            ) : (
                <Link href={`/findings/${task.findingId}`}>
                    {task.findingTitle ?? `Finding #${task.findingId}`}
                </Link>
            )}
        </span>
    );
}

/** Completing is limited to the assignee (or an admin) — the server enforces it, not this button. */
function TaskAction({ task, onComplete }: { task: TaskRow; onComplete: (task: TaskRow) => void }) {
    if (task.status === 'done') {
        return (
            <span className="field-hint" style={{ marginTop: 0 }}>
                {task.completedAt === null ? 'Completed' : `Done ${formatDate(task.completedAt)}`}
            </span>
        );
    }

    return (
        <button type="button" className="toolbar-btn" onClick={() => onComplete(task)}>
            <CircleCheckBig aria-hidden /> Mark done
        </button>
    );
}
