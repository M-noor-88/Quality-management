import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    ClipboardList,
    History,
    Info,
    MessagesSquare,
    Paperclip,
    RotateCcw,
    Route,
    ShieldCheck,
    TriangleAlert,
} from 'lucide-react';

import { CommentComposer } from '@/Components/findings/CommentComposer';
import { CommentThread } from '@/Components/findings/CommentThread';
import { CorrectiveActionDialog } from '@/Components/findings/CorrectiveActionDialog';
import { FindingEvidence } from '@/Components/findings/FindingEvidence';
import { FindingSeverityBadge } from '@/Components/findings/FindingSeverityBadge';
import { FindingStatusBadge } from '@/Components/findings/FindingStatusBadge';
import { useConfirm } from '@/Components/ui/confirm';
import { AppLayout } from '@/Layouts/AppLayout';
import { formatDate, formatDateTime } from '@/lib/dates';
import type { ActionStatus, CorrectiveActionNode, FindingDetail, SharedProps } from '@/types';

interface ShowProps {
    finding: FindingDetail;
    users: { id: number; name: string }[];
}

/** The CAPA lifecycle as design-system pills — the same progression the finding status uses. */
const ACTION_STATUS: Record<ActionStatus, { label: string; pill: string }> = {
    open: { label: 'Open', pill: 'st-inactive' },
    in_progress: { label: 'In progress', pill: 'st-pending' },
    implemented: { label: 'Implemented', pill: 'st-info' },
    verified: { label: 'Verified', pill: 'st-active' },
    closed: { label: 'Closed', pill: 'st-active' },
};

/** Timeline events that read as good news or as a warning get a tinted marker. */
const TIMELINE_TONE: Record<string, string> = {
    Raised: ' warn',
    Implemented: ' ok',
    Verified: ' ok',
    Closed: ' ok',
};

const PROSE = {
    fontSize: 12.5,
    color: 'var(--ink-soft)',
    lineHeight: 1.85,
    whiteSpace: 'pre-line',
} as const;

/**
 * How many whole days past its due date a finding is, in the reader's own timezone. Returns
 * `null` when it isn't late — the server's `isOverdue` stays the authority on *whether* it is,
 * this only puts a number on it.
 */
function daysOverdue(dueDate: string | null): number | null {
    if (dueDate === null) {
        return null;
    }

    const parts = dueDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return null;
    }

    const due = Date.UTC(parts[0], parts[1] - 1, parts[2]);
    const now = new Date();
    const today = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());
    const days = Math.round((today - due) / 86_400_000);

    return days > 0 ? days : null;
}

/**
 * Finding detail — `designs/24_finding_detail.html` (archetype C). The record and its closed
 * loop: details, corrective actions and discussion on the left; workflow, evidence and the
 * audit trail on the right.
 *
 * Every action button is gated by the **server-computed** capabilities on `FindingData`, and the
 * server re-enforces each one (R-4, R16, R17). Nothing here decides who may do what.
 */
export default function Show({ finding, users }: ShowProps) {
    const errors = usePage<SharedProps>().props.errors as Record<string, string> | undefined;
    const caps = finding.capabilities;
    const confirm = useConfirm();

    const late = finding.isOverdue ? daysOverdue(finding.dueDate) : null;
    const awaitingVerification = finding.status === 'pending_verification';

    async function approveAndClose() {
        const ok = await confirm({
            title: 'Approve & close finding',
            description:
                'This verifies every implemented corrective action and closes the finding under your name. It needs at least one piece of evidence.',
            confirmLabel: 'Approve & close',
        });
        if (ok) {
            router.post(`/findings/${finding.id}/approve`, {}, { preserveScroll: true });
        }
    }

    async function reopen() {
        const ok = await confirm({
            title: 'Reopen finding',
            description: 'Reopen this finding so it can be worked on again?',
            confirmLabel: 'Reopen',
        });
        if (ok) {
            router.post(`/findings/${finding.id}/reopen`, {}, { preserveScroll: true });
        }
    }

    function implement(capa: CorrectiveActionNode) {
        router.post(`/corrective-actions/${capa.id}/implement`, {}, { preserveScroll: true });
    }

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Findings', href: '/findings' }, { label: finding.title }]}
        >
            <Head title={finding.title} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">{finding.title}</div>
                    <div className="page-subtitle">
                        <span className="mono">#{finding.id}</span>
                        {finding.managementSystem !== null && ` · ${finding.managementSystem}`}
                        {finding.department !== null && ` · ${finding.department}`}
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="toolbar-btn" href="/findings">
                        <ArrowLeft aria-hidden /> All findings
                    </Link>
                    {caps.approveClose && (
                        <button type="button" className="btn-add" onClick={approveAndClose}>
                            <CheckCircle2 aria-hidden /> Approve &amp; Close
                        </button>
                    )}
                </div>
            </div>

            <div className="chip-row" style={{ marginBottom: 16 }}>
                <FindingSeverityBadge severity={finding.severity} />
                <FindingStatusBadge status={finding.status} />
                {finding.isOverdue && (
                    <span className="status-pill st-rejected">
                        <span className="dot" aria-hidden />
                        {late === null
                            ? 'Overdue'
                            : `Overdue by ${late} day${late === 1 ? '' : 's'}`}
                    </span>
                )}
            </div>

            {errors?.workflow && (
                <div className="note danger" style={{ marginBottom: 16 }}>
                    <TriangleAlert aria-hidden />
                    <div>{errors.workflow}</div>
                </div>
            )}

            <div className="grid-2">
                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ClipboardList />
                                    </span>
                                    Details
                                </div>
                                <div className="subtitle">
                                    What was observed, against which requirement, and who owns
                                    closing it
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="info-grid">
                                <div className="info-item">
                                    <div className="il">MANAGEMENT SYSTEM</div>
                                    <div className="iv">{finding.managementSystem ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">DEPARTMENT</div>
                                    <div className="iv">{finding.department ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">CLAUSE</div>
                                    <div className="iv mono">{finding.clauseRef ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">OWNER</div>
                                    <div className="iv">{finding.owner ?? 'Unassigned'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">RAISED BY</div>
                                    <div className="iv">{finding.raisedBy ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">DUE</div>
                                    <div
                                        className="iv mono"
                                        style={
                                            finding.isOverdue
                                                ? { color: 'var(--danger-ink)', fontWeight: 700 }
                                                : undefined
                                        }
                                    >
                                        {formatDate(finding.dueDate)}
                                    </div>
                                </div>
                                {finding.closedBy !== null && (
                                    <div className="info-item">
                                        <div className="il">CLOSED BY</div>
                                        <div className="iv">{finding.closedBy}</div>
                                    </div>
                                )}
                                {finding.closedAt !== null && (
                                    <div className="info-item">
                                        <div className="il">CLOSED ON</div>
                                        <div className="iv mono">
                                            {formatDate(finding.closedAt)}
                                        </div>
                                    </div>
                                )}
                            </div>

                            {finding.description !== null && finding.description.trim() !== '' && (
                                <>
                                    <div className="divider" />
                                    <div className="form-section-title">Description</div>
                                    <div style={PROSE}>{finding.description}</div>
                                </>
                            )}
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Route />
                                    </span>
                                    Corrective actions
                                </div>
                                <div className="subtitle">
                                    Each one treats a root cause, not a symptom
                                </div>
                            </div>
                            {caps.addCorrectiveAction && (
                                <CorrectiveActionDialog findingId={finding.id} users={users} />
                            )}
                        </div>
                        <div className="card-body">
                            {finding.correctiveActions.length === 0 ? (
                                <div className="note">
                                    <Route aria-hidden />
                                    <div>
                                        No corrective action yet. Adding the first one moves this
                                        finding to <b>in progress</b>.
                                    </div>
                                </div>
                            ) : (
                                finding.correctiveActions.map((capa, index) => (
                                    <div key={capa.id}>
                                        {/* The divider carries its own 18px margins — a second
                                            corrective action needs no extra spacing of its own. */}
                                        {index > 0 && <div className="divider" />}

                                        <div
                                            className="chip-row"
                                            style={{ alignItems: 'center', marginBottom: 14 }}
                                        >
                                            <span
                                                className={`status-pill ${ACTION_STATUS[capa.status].pill}`}
                                            >
                                                <span className="dot" aria-hidden />
                                                {ACTION_STATUS[capa.status].label}
                                            </span>
                                            {capa.verifiedBy !== null && (
                                                <span
                                                    className="field-hint"
                                                    style={{ marginTop: 0 }}
                                                >
                                                    Verified by {capa.verifiedBy} on{' '}
                                                    <span className="mono">
                                                        {formatDate(capa.verifiedAt)}
                                                    </span>
                                                </span>
                                            )}
                                        </div>

                                        <div
                                            className="info-grid"
                                            style={{
                                                gridTemplateColumns: '1fr 1fr',
                                                marginBottom: 16,
                                            }}
                                        >
                                            <div className="info-item">
                                                <div className="il">OWNER</div>
                                                <div className="iv">
                                                    {capa.owner ?? 'Unassigned'}
                                                </div>
                                            </div>
                                            <div className="info-item">
                                                <div className="il">TARGET</div>
                                                <div className="iv mono">
                                                    {formatDate(capa.targetDate)}
                                                </div>
                                            </div>
                                        </div>

                                        {capa.rootCause !== null &&
                                            capa.rootCause.trim() !== '' && (
                                                <>
                                                    <div className="form-section-title">
                                                        Root cause
                                                    </div>
                                                    <div style={{ ...PROSE, marginBottom: 14 }}>
                                                        {capa.rootCause}
                                                    </div>
                                                </>
                                            )}

                                        {capa.actionPlan !== null &&
                                            capa.actionPlan.trim() !== '' && (
                                                <>
                                                    <div className="form-section-title">
                                                        Action plan
                                                    </div>
                                                    <div style={PROSE}>{capa.actionPlan}</div>
                                                </>
                                            )}

                                        {caps.implement &&
                                            (capa.status === 'open' ||
                                                capa.status === 'in_progress') && (
                                                <button
                                                    type="button"
                                                    className="btn-add"
                                                    style={{
                                                        width: '100%',
                                                        justifyContent: 'center',
                                                        marginTop: 18,
                                                    }}
                                                    onClick={() => implement(capa)}
                                                >
                                                    <CheckCircle2 aria-hidden /> Mark implemented
                                                </button>
                                            )}
                                    </div>
                                ))
                            )}

                            {awaitingVerification && (
                                <div className="note info" style={{ marginTop: 18 }}>
                                    <Info aria-hidden />
                                    <div>
                                        Every corrective action is implemented. The finding is
                                        waiting on <b>verification of effectiveness</b> — once a
                                        manager or admin confirms it, closing becomes available.
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <MessagesSquare />
                                    </span>
                                    Discussion
                                </div>
                                <div className="subtitle">
                                    {finding.comments.length === 0
                                        ? 'Your team’s notes and your QMS consultant’s recommendations'
                                        : `${finding.comments.length} message${finding.comments.length === 1 ? '' : 's'} between your team and your consultant`}
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <CommentThread comments={finding.comments} />
                            {caps.comment && (
                                <CommentComposer postUrl={`/findings/${finding.id}/comments`} />
                            )}
                        </div>
                    </div>
                </div>

                <div className="stack">
                    {(caps.approveClose || caps.reopen) && (
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <ShieldCheck />
                                        </span>
                                        Workflow
                                    </div>
                                    <div className="subtitle">
                                        One approver closes the loop — there is no approval chain
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                {caps.approveClose && (
                                    <div className="note info">
                                        <Info aria-hidden />
                                        <div>
                                            <b>Approve &amp; Close</b> is in the header above. It
                                            verifies the implemented corrective actions, is stamped
                                            with your name, and is refused unless the finding or one
                                            of its actions carries <b>evidence</b>.
                                        </div>
                                    </div>
                                )}
                                {caps.reopen && (
                                    <>
                                        <button
                                            type="button"
                                            className="btn-secondary"
                                            style={{ width: '100%', justifyContent: 'center' }}
                                            onClick={reopen}
                                        >
                                            <RotateCcw aria-hidden /> Reopen
                                        </button>
                                        <div className="note" style={{ marginTop: 14 }}>
                                            <RotateCcw aria-hidden />
                                            <div>
                                                Reopening puts the finding back into the loop. The
                                                closed record stays in the audit trail — nothing is
                                                erased.
                                            </div>
                                        </div>
                                    </>
                                )}
                            </div>
                        </div>
                    )}

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Paperclip />
                                    </span>
                                    Evidence
                                </div>
                                <div className="subtitle">
                                    What proves the observation and the fix
                                </div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            <FindingEvidence
                                findingId={finding.id}
                                evidence={finding.evidence}
                                canAttach={caps.attachEvidence}
                            />
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <History />
                                    </span>
                                    Finding trail
                                </div>
                                <div className="subtitle">
                                    Every step is written to the audit log
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="timeline">
                                {finding.timeline.map((event, index) => (
                                    <div
                                        className={`tl-item${TIMELINE_TONE[event.label] ?? ''}`}
                                        key={`${event.label}-${event.at ?? index}`}
                                    >
                                        <div className="tl-t">{event.label}</div>
                                        {event.by !== null && (
                                            <div className="tl-d">{event.by}</div>
                                        )}
                                        <div className="tl-m">{formatDateTime(event.at)}</div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
