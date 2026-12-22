import { Link } from '@inertiajs/react';
import {
    CircleAlert,
    CircleCheckBig,
    ClipboardList,
    Clock,
    PauseCircle,
    TriangleAlert,
    UserX,
    type LucideIcon,
} from 'lucide-react';

import { formatDateTime, formatRelative } from '@/lib/dates';
import type { PlatformOrgHealth } from '@/types';

interface PlatformNeedsAttentionProps {
    health: PlatformOrgHealth[];
    /** Uncovered clients only mean something to a super admin; a consultant's scope is covered. */
    isSuperAdmin: boolean;
}

interface Flag {
    org: PlatformOrgHealth;
    icon: LucideIcon;
    /** `.sq-ic` tint — matches the pill, so the row reads at a glance. */
    tone: 'danger' | 'warn' | 'info';
    /** The scannable reason, kept to a short phrase. */
    reason: string;
    pill: string;
    pillLabel: string;
}

/** How many rows the card shows before it defers to the health table below it. */
const VISIBLE = 6;

/**
 * The triage list: which clients need a person, in the order they need one.
 *
 * A dashboard that only reports numbers makes the reader do the triage. This one has already done
 * it — the rules below are the firm's actual escalation order, encoded once, so every consultant
 * reads the portfolio the same way.
 *
 * Each client appears **once**, under its most severe reason: a suspended account outranks overdue
 * findings, which outrank an unfinished setup. Deriving it entirely from the `health` payload keeps
 * this free — no extra query, and it can never disagree with the table underneath it.
 */
export function PlatformNeedsAttention({ health, isSuperAdmin }: PlatformNeedsAttentionProps) {
    const flagged = new Map<string, Flag>();

    // 1. Suspended — nobody at the client can work at all.
    for (const org of health.filter((one) => one.status === 'suspended')) {
        flagged.set(org.id, {
            org,
            icon: PauseCircle,
            tone: 'danger',
            reason: 'Account suspended — every user is locked out',
            pill: 'st-rejected',
            pillLabel: 'Suspended',
        });
    }

    // 2. Overdue findings — a commitment to a due date has already been missed.
    for (const org of health
        .filter((one) => one.overdueFindings > 0)
        .sort((a, b) => b.overdueFindings - a.overdueFindings)) {
        if (!flagged.has(org.id)) {
            flagged.set(org.id, {
                org,
                icon: TriangleAlert,
                tone: 'danger',
                reason: `${org.overdueFindings} finding${org.overdueFindings === 1 ? '' : 's'} past the agreed due date`,
                pill: 'st-rejected',
                pillLabel: `${org.overdueFindings} overdue`,
            });
        }
    }

    // 3. No consultant — the client is paying for advice nobody is assigned to give.
    if (isSuperAdmin) {
        for (const org of health.filter(
            (one) => one.status !== 'archived' && one.consultants.length === 0,
        )) {
            if (!flagged.has(org.id)) {
                flagged.set(org.id, {
                    org,
                    icon: UserX,
                    tone: 'warn',
                    reason: 'No consultant assigned to advise this client',
                    pill: 'st-pending',
                    pillLabel: 'Unassigned',
                });
            }
        }
    }

    // 4. Setup unfinished — onboarding has not landed yet.
    for (const org of health.filter((one) => one.status !== 'archived' && !one.setupCompleted)) {
        if (!flagged.has(org.id)) {
            flagged.set(org.id, {
                org,
                icon: ClipboardList,
                tone: 'warn',
                reason: 'Still building its quality system',
                pill: 'st-pending',
                pillLabel: 'In setup',
            });
        }
    }

    // 5. Open findings — work in progress, not yet late. The mildest reason, so it comes last.
    for (const org of health
        .filter((one) => one.openFindings > 0)
        .sort((a, b) => b.openFindings - a.openFindings)) {
        if (!flagged.has(org.id)) {
            flagged.set(org.id, {
                org,
                icon: CircleAlert,
                tone: 'info',
                reason: `${org.openFindings} open finding${org.openFindings === 1 ? '' : 's'} awaiting a corrective action`,
                pill: 'st-info',
                pillLabel: `${org.openFindings} open`,
            });
        }
    }

    const all = [...flagged.values()];
    const rows = all.slice(0, VISIBLE);

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <CircleAlert />
                        </span>
                        Needs attention
                    </div>
                </div>
                {all.length > 0 && (
                    <span className="type-tag">
                        {all.length} of {health.length}
                    </span>
                )}
            </div>

            <div className="card-body" style={{ paddingTop: 6 }}>
                {rows.length === 0 ? (
                    <>
                        <div className="note ok">
                            <CircleCheckBig aria-hidden />
                            <div>
                                Every client is active, staffed, set up and clear of open findings.
                            </div>
                        </div>

                        {/* An all-clear used to end the card in one green line, which left the
                            busiest-looking panel on the page empty exactly when the portfolio was
                            healthy. The clear state still owes the reader something: the clients
                            that have moved most recently, so "quiet" can be told from "asleep". */}
                        <RecentlyActive health={health} />
                    </>
                ) : (
                    <>
                        {rows.map(({ org, icon: Icon, tone, reason, pill, pillLabel }) => (
                            <Link
                                className="list-link"
                                href={`/organizations/${org.slug}`}
                                key={org.id}
                            >
                                <div className={`sq-ic ${tone}`} aria-hidden>
                                    <Icon />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">{org.name}</div>
                                    <div className="lr-sub">{reason}</div>
                                </div>
                                <span className={`status-pill ${pill}`}>
                                    <span className="dot" aria-hidden />
                                    {pillLabel}
                                </span>
                            </Link>
                        ))}

                        {all.length > rows.length && (
                            <div className="field-hint" style={{ marginTop: 12 }}>
                                Showing the {rows.length} most urgent of {all.length}.{' '}
                                <Link href="/organizations">See all organizations</Link>
                            </div>
                        )}
                    </>
                )}
            </div>
        </div>
    );
}

/** How many clients the clear-state list shows. */
const RECENT = 5;

/**
 * The clients that have moved most recently — the all-clear's supporting detail.
 *
 * "Nothing needs attention" is good news and a dead end: it tells the reader to stop without
 * telling them anything about the portfolio they are responsible for. These five rows answer the
 * next question, which is whether the quiet is people working steadily or nobody logging in at all.
 *
 * Derived from the same `health` payload — no extra query. A client the rollup has never seen
 * activity for sorts last and says so, rather than being dropped.
 */
function RecentlyActive({ health }: { health: PlatformOrgHealth[] }) {
    const rows = [...health]
        .sort((a, b) => (b.lastActivity ?? '').localeCompare(a.lastActivity ?? ''))
        .slice(0, RECENT);

    if (rows.length === 0) {
        return null;
    }

    return (
        <>
            <div className="section-head" style={{ marginTop: 16, marginBottom: 4 }}>
                <span className="sh-title" style={{ fontSize: 12.5 }}>
                    Recently active
                </span>
                <Link href="/organizations" className="type-tag">
                    All clients
                </Link>
            </div>

            {rows.map((org) => (
                <Link className="list-link" href={`/organizations/${org.slug}`} key={org.id}>
                    <div className="sq-ic" aria-hidden>
                        <Clock />
                    </div>
                    <div className="lr-main">
                        <div className="lr-title" dir="auto">
                            {org.name}
                        </div>
                        <div className="lr-sub">
                            {org.users} {org.users === 1 ? 'user' : 'users'}
                            {org.standards.length > 0 && <> · {org.standards[0]}</>}
                        </div>
                    </div>
                    <span className="feed-time" title={formatDateTime(org.lastActivity)}>
                        {org.lastActivity === null
                            ? 'no activity'
                            : formatRelative(org.lastActivity)}
                    </span>
                </Link>
            ))}
        </>
    );
}
