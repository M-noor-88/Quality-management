import { Link } from '@inertiajs/react';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { CircleCheckBig, Clock, UserPlus, UserX } from 'lucide-react';

import { Paginator } from '@/Components/data/Paginator';
import { usePagination } from '@/hooks/usePagination';
import { formatDateTime, formatRelative } from '@/lib/dates';
import type { CoverageClient } from '@/types';

interface CoverageGapsProps {
    uncovered: CoverageClient[];
    silent: CoverageClient[];
}

/** Rows shown per gap list before it becomes a window onto a longer one (rule 11). */
const PAGE_SIZE = 5;

/**
 * The clients nobody is serving — the reason this page exists.
 *
 * Two failures, kept apart because they need different actions. **Uncovered** is an assignment
 * problem: nobody has been given the client, so the fix is one click on the org's profile.
 * **At risk** is a delivery problem: someone *has* been given it and has not opened it, so the fix
 * is a conversation with a named person. Merging them into one "problem clients" list would hide
 * which of the two you are looking at.
 *
 * Both are stated first on the page and in warning colour. An unassigned client is a service the
 * firm is already being paid for and not delivering; a silent one is the same failure with a name
 * attached to it.
 *
 * When both are empty the card says the all-clear out loud (rule 14) rather than rendering two
 * identical empty boxes — a console that looks the same on a good day and a bad one stops being read.
 */
export function CoverageGaps({ uncovered, silent }: CoverageGapsProps) {
    const uncoveredPage = usePagination(uncovered, PAGE_SIZE);
    const silentPage = usePagination(silent, PAGE_SIZE);

    if (uncovered.length === 0 && silent.length === 0) {
        return (
            <div className="card">
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <CircleCheckBig />
                            </span>
                            Not being served
                        </div>
                    </div>
                </div>
                <div className="card-body">
                    <div className="note ok">
                        <CircleCheckBig aria-hidden />
                        <div>
                            Every client has a consultant, and every consultant has opened their
                            clients inside the window. Nothing is drifting.
                        </div>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <UserX />
                        </span>
                        Not being served
                    </div>
                    <div className="subtitle">
                        Clients with no consultant, and clients whose consultant has gone quiet.
                    </div>
                </div>
            </div>

            <div className="card-body" style={{ paddingTop: 6 }}>
                {/* Rule 14: a gap list at zero is removed, not rendered as an empty box. */}
                {uncovered.length > 0 && (
                    <>
                        <div className="section-head" style={{ marginBottom: 4 }}>
                            <span className="sh-title" style={{ fontSize: 12.5 }}>
                                No consultant assigned
                            </span>
                            <span className="type-tag">{uncovered.length}</span>
                        </div>

                        {uncoveredPage.visible.map((client) => (
                            <Link
                                className="list-link"
                                href={`/organizations/${client.slug}`}
                                key={client.id}
                            >
                                <OrgAvatar
                                    name={client.name}
                                    status={client.status}
                                    slug={client.slug}
                                />
                                <div className="lr-main">
                                    <div className="lr-title" dir="auto">
                                        {client.name}
                                    </div>
                                    <div className="lr-sub">
                                        {client.setupCompleted
                                            ? 'Live on its system'
                                            : 'Still onboarding'}
                                        {client.daysSinceOnboarding !== null && (
                                            <>
                                                {' '}
                                                · with QMS {client.daysSinceOnboarding}{' '}
                                                {client.daysSinceOnboarding === 1 ? 'day' : 'days'}
                                            </>
                                        )}
                                        {client.openFindings > 0 && (
                                            <> · {client.openFindings} open</>
                                        )}
                                    </div>
                                </div>
                                <span className="status-pill st-rejected">
                                    <span className="dot" aria-hidden />
                                    Assign
                                </span>
                            </Link>
                        ))}

                        <Paginator page={uncoveredPage} noun="client" />
                    </>
                )}

                {silent.length > 0 && (
                    <>
                        <div
                            className="section-head"
                            style={{ marginTop: uncovered.length > 0 ? 16 : 0, marginBottom: 4 }}
                        >
                            <span className="sh-title" style={{ fontSize: 12.5 }}>
                                Assigned, but nobody has opened it
                            </span>
                            <span className="type-tag">{silent.length}</span>
                        </div>

                        {silentPage.visible.map((client) => (
                            <Link
                                className="list-link"
                                href={`/organizations/${client.slug}`}
                                key={client.id}
                            >
                                <div className="sq-ic warn" aria-hidden>
                                    <Clock />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title" dir="auto">
                                        {client.name}
                                    </div>
                                    <div className="lr-sub">
                                        {/* Naming the owner is the point — this is a delivery
                                            problem, and a delivery problem belongs to a person. */}
                                        {client.owners.map((owner) => owner.name).join(', ')}
                                        {' · '}
                                        {client.lastContactAt === null
                                            ? 'never opened'
                                            : `last opened ${formatRelative(client.lastContactAt)}`}
                                    </div>
                                </div>
                                <span
                                    className="status-pill st-pending"
                                    title={
                                        client.lastContactAt === null
                                            ? `Assigned ${formatDateTime(client.assignedSince)}`
                                            : formatDateTime(client.lastContactAt)
                                    }
                                >
                                    <span className="dot" aria-hidden />
                                    {client.daysSilent} {client.daysSilent === 1 ? 'day' : 'days'}
                                </span>
                            </Link>
                        ))}

                        <Paginator page={silentPage} noun="client" />
                    </>
                )}

                {uncovered.length > 0 && (
                    <div className="kpi-foot">
                        <UserPlus aria-hidden style={{ width: 13, height: 13 }} /> Assign a
                        consultant from the client&rsquo;s profile.
                    </div>
                )}
            </div>
        </div>
    );
}
