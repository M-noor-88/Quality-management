import { Link } from '@inertiajs/react';
import { Network, TriangleAlert, UserPlus } from 'lucide-react';

import { Paginator } from '@/Components/data/Paginator';
import { usePagination } from '@/hooks/usePagination';
import { initials } from '@/lib/initials';
import type { CoverageSummary } from '@/types';

/**
 * Consultants per page. Three keeps the card the same height as the Onboarding panel beside it;
 * a longer roster pages rather than stretching one column past the other.
 */
const PAGE_SIZE = 3;

/**
 * Who is carrying which clients — the resource question a practice actually runs on.
 *
 * Two facts here exist nowhere else in the Console today: **which consultants are idle**, and
 * **which clients nobody is assigned to**. Assignment lives buried in a panel on each organization's
 * profile, so answering either meant opening every client in turn. An unassigned client is a
 * service-delivery failure the firm is already being paid for, which is why it is stated first and
 * in warning colour rather than left as an absence to notice.
 *
 * A preview of the Coverage page, built from data the dashboard already loads.
 */
export function ConsultantLoad({ coverage }: { coverage: CoverageSummary }) {
    const { consultants, unassignedClients, busiest } = coverage;
    const page = usePagination(consultants, PAGE_SIZE);
    const idle = consultants.filter((one) => one.clients === 0).length;

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <Network />
                        </span>
                        Coverage
                    </div>
                    <div className="subtitle">Which consultant is carrying which clients.</div>
                </div>
                <Link href="/consultants" className="type-tag">
                    Roster
                </Link>
            </div>

            <div className="card-body">
                {unassignedClients > 0 && (
                    <div className="note warn" style={{ marginBottom: 14 }}>
                        <TriangleAlert aria-hidden />
                        <div>
                            <b>
                                {unassignedClients}{' '}
                                {unassignedClients === 1 ? 'client has' : 'clients have'} no
                                consultant
                            </b>{' '}
                            — nobody is assigned to advise them.
                        </div>
                    </div>
                )}

                {consultants.length === 0 ? (
                    <div className="empty-inline">
                        <UserPlus aria-hidden />
                        <div>
                            <div className="ei-title">No active consultants</div>
                            <div className="ei-sub">
                                <Link href="/consultants">Add one</Link> to start assigning clients.
                            </div>
                        </div>
                    </div>
                ) : (
                    <div className="load-rows">
                        {page.visible.map((consultant) => (
                            <Link
                                className="load-row"
                                href={`/consultants/${consultant.id}`}
                                key={consultant.id}
                            >
                                <span className="load-avatar" aria-hidden>
                                    {initials(consultant.name)}
                                </span>
                                <span className="load-body">
                                    <span className="load-name">{consultant.name}</span>
                                    <span className="load-track" aria-hidden>
                                        <span
                                            style={{
                                                width:
                                                    busiest === null || busiest === 0
                                                        ? '0%'
                                                        : `${Math.round((consultant.clients / busiest) * 100)}%`,
                                            }}
                                        />
                                    </span>
                                </span>
                                <span className="load-meta">
                                    {consultant.clients === 0 ? (
                                        // Idle is information, not an error — it is spare capacity.
                                        <span className="status-pill st-inactive">
                                            <span className="dot" aria-hidden />
                                            Available
                                        </span>
                                    ) : (
                                        <>
                                            <span className="n">{consultant.clients}</span>
                                            <span className="u">
                                                {consultant.clients === 1 ? 'client' : 'clients'}
                                            </span>
                                        </>
                                    )}
                                </span>
                            </Link>
                        ))}
                    </div>
                )}

                {idle > 0 && (
                    <div className="kpi-foot">
                        <span className="strong">{idle}</span>{' '}
                        {idle === 1 ? 'consultant has' : 'consultants have'} no clients — spare
                        capacity for the next engagement
                    </div>
                )}

                {/* No action link here — the card header already carries "Roster", and two links
                    to the same page in one card is noise. */}
                <Paginator page={page} noun="consultant" />
            </div>
        </div>
    );
}
