import { Head, Link } from '@inertiajs/react';
import { Network, UserMinus, UserPlus, Users } from 'lucide-react';

import { DistributionBars, type DistributionRow } from '@/Components/data/DistributionBars';
import { Paginator } from '@/Components/data/Paginator';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { CoverageBand } from '@/Components/platform/CoverageBand';
import { CoverageGaps } from '@/Components/platform/CoverageGaps';
import { CoverageRoster } from '@/Components/platform/CoverageRoster';
import { CoverageStandards } from '@/Components/platform/CoverageStandards';
import { usePagination } from '@/hooks/usePagination';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDateTime, formatRelative } from '@/lib/dates';
import type { CoveragePayload } from '@/types';

interface CoverageIndexProps {
    coverage: CoveragePayload;
}

/** Assignment changes per page - enough to cover a normal week without lengthening the page. */
const PAGE_SIZE = 8;

/**
 * Coverage — is every client actually being served, and can the roster absorb it?
 *
 * The dashboard's Coverage card answers "how many clients does each consultant have". That is a
 * headcount, and a headcount hides the two ways a practice fails: a client assigned to someone who
 * has not opened it in weeks, and a book that looks fine by client count while the work inside it
 * does not fit in a week. This page is built around those two, in that order.
 *
 * Archetype: **executive** (DESIGN.md §6.1) — context, then health, then attention, then the
 * breakdown, then the record of what changed. Deliberately not an index table: "who is not being
 * served" is a shape, and a sortable list of consultants does not answer it.
 *
 * Everything is derived from central tables the Console already reads plus the visit history the
 * audit trail has recorded since Sprint 17. No new table, no new column, no writes.
 */
export default function CoverageIndex({ coverage }: CoverageIndexProps) {
    const {
        summary,
        segments,
        uncovered,
        silent,
        roster,
        load,
        standards,
        assignments,
        thresholds,
        refreshedAt,
    } = coverage;

    // The server sends `null` for "no tone"; DistributionRow's key is optional, which is not the
    // same type. Mapped here rather than loosening the shared component's contract.
    const bars: DistributionRow[] = load.map((bar) => ({
        label: bar.label,
        meta: bar.meta,
        percent: bar.percent,
        tone: bar.tone ?? undefined,
    }));

    return (
        <PlatformLayout breadcrumbs={[{ label: 'Practice' }, { label: 'Coverage' }]}>
            <Head title="Coverage" />

            <div className="page-title-row fade-up">
                <div>
                    <div className="page-title">Coverage</div>
                    <div className="page-subtitle">
                        Who is serving whom, how recently, and what the roster is carrying — across
                        all {summary.clients} active {summary.clients === 1 ? 'client' : 'clients'}.
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="btn-add" href="/consultants">
                        <Users aria-hidden /> Consultant roster
                    </Link>
                </div>
            </div>

            {summary.clients === 0 ? (
                <EmptyPanel
                    icon={Network}
                    title="No active clients"
                    description="Coverage compares the client list against the consultant roster. Onboard an organization and it will appear here."
                    action={
                        <Link className="btn-add" href="/organizations/create">
                            <UserPlus aria-hidden /> Onboard organization
                        </Link>
                    }
                />
            ) : (
                <>
                    {/* ── 1. The one figure the page exists to state ─────────────────────── */}
                    <CoverageBand segments={segments} thresholds={thresholds} />

                    {/* ── 2. Attention, then the breakdown, in the wide column ───────────────
                        The gaps card alone is shorter than the rail beside it, which left the
                        widest part of the page empty. The roster belongs under it anyway: you read
                        who is not being served, then who is carrying what. The rail takes the three
                        supporting reads, so both columns end at roughly the same place. */}
                    <div className="split-main" style={{ marginTop: 16 }}>
                        <div className="stack">
                            <CoverageGaps uncovered={uncovered} silent={silent} />
                            <CoverageRoster roster={roster} />
                        </div>

                        <div className="stack">
                            <div className="card">
                                <div className="card-header">
                                    <div className="card-title-block">
                                        <div className="title">
                                            <span className="title-ic" aria-hidden>
                                                <Network />
                                            </span>
                                            Load
                                        </div>
                                        <div className="subtitle">
                                            Open findings carried, per consultant.
                                        </div>
                                    </div>
                                </div>
                                <div className="card-body">
                                    {bars.length === 0 ? (
                                        <div className="empty-inline">
                                            <UserPlus aria-hidden />
                                            <div>
                                                <div className="ei-title">
                                                    No active consultants
                                                </div>
                                                <div className="ei-sub">
                                                    <Link href="/consultants">Add one</Link> to
                                                    start assigning clients.
                                                </div>
                                            </div>
                                        </div>
                                    ) : (
                                        <>
                                            <DistributionBars rows={bars} />
                                            {summary.idle > 0 && (
                                                <div className="kpi-foot">
                                                    <span className="strong">{summary.idle}</span>{' '}
                                                    of {summary.consultants}{' '}
                                                    {summary.idle === 1
                                                        ? 'consultants carries'
                                                        : 'consultants carry'}{' '}
                                                    no clients — spare capacity for the next
                                                    engagement
                                                </div>
                                            )}
                                        </>
                                    )}
                                </div>
                            </div>

                            <CoverageStandards rows={standards} />
                        </div>
                    </div>

                    {/* 3. What changed. Full width and paginated: as a rail feed every row
                        wrapped onto three lines and the list grew without limit, so the page
                        ended in a column of text the reader scrolled past to reach nothing.
                        The same rows as a table are columns that align down the page, and a
                        window onto them keeps the page a fixed height however long the
                        history gets (rule 11). */}
                    <AssignmentHistory rows={assignments} />
                </>
            )}

            {refreshedAt !== null && (
                <div className="field-hint" style={{ marginTop: 14 }}>
                    Client figures from the last rollup,{' '}
                    <span title={formatDateTime(refreshedAt)}>{formatRelative(refreshedAt)}</span>.
                    Contact history is live.
                </div>
            )}
        </PlatformLayout>
    );
}

/**
 * Who moved which client onto or off whose plate.
 *
 * Coverage changes are the one part of this page that is an *event* rather than a state, and an
 * unexplained reassignment is the most common reason a client goes quiet — the new consultant did
 * not know they had it. Reading the same audit trail the rest of the page measures contact from.
 *
 * A **table**, not a feed. Every row here has the same five parts — who, what, which client, who
 * made the change, when — and repeating parts are columns: they align down the page, they can be
 * scanned without being read, and they do not wrap onto three lines inside a narrow rail. It is
 * also a **window** (§5 rule 11): the history only ever grows, and a panel that grows with it makes
 * the page longer every week until nobody scrolls to the end of it.
 */
function AssignmentHistory({ rows }: { rows: CoveragePayload['assignments'] }) {
    const page = usePagination(rows, PAGE_SIZE);

    return (
        <div className="card" style={{ marginTop: 16 }}>
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <UserMinus />
                        </span>
                        Assignment history
                    </div>
                    <div className="subtitle">Recent changes to who covers which client.</div>
                </div>
                <Link href="/audit-log" className="type-tag">
                    Full activity
                </Link>
            </div>

            <div className="card-body">
                {rows.length === 0 ? (
                    <div className="empty-inline">
                        <UserPlus aria-hidden />
                        <div>
                            <div className="ei-title">No assignment changes recorded</div>
                            <div className="ei-sub">
                                Assignments made from an organization&rsquo;s profile appear here.
                            </div>
                        </div>
                    </div>
                ) : (
                    <>
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th scope="col" style={{ width: 200 }}>
                                        Consultant
                                    </th>
                                    <th scope="col" style={{ width: 130 }}>
                                        Change
                                    </th>
                                    <th scope="col">Client</th>
                                    <th scope="col" className="col-mid" style={{ width: 170 }}>
                                        Made by
                                    </th>
                                    <th scope="col" style={{ width: 140, textAlign: 'end' }}>
                                        When
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {page.visible.map((row) => {
                                    const assigned = row.action === 'assigned_consultant';

                                    return (
                                        <tr key={row.id}>
                                            <td>
                                                <span className="cell-name" dir="auto">
                                                    {row.consultant ?? 'A consultant'}
                                                </span>
                                            </td>
                                            <td>
                                                {/* DESIGN.md §28: the direction is a word as well
                                                    as a colour — an assignment and a removal must
                                                    not differ only by hue. */}
                                                <span
                                                    className={
                                                        assigned
                                                            ? 'status-pill st-active'
                                                            : 'status-pill st-pending'
                                                    }
                                                >
                                                    <span className="dot" aria-hidden />
                                                    {assigned ? 'Assigned' : 'Removed'}
                                                </span>
                                            </td>
                                            <td>
                                                {/* Rule 16: production client names are Arabic
                                                    inside an LTR layout and must be isolated. */}
                                                {row.tenantSlug === null ? (
                                                    <span dir="auto">
                                                        {row.tenant ?? 'A client'}
                                                    </span>
                                                ) : (
                                                    <Link
                                                        href={'/organizations/' + row.tenantSlug}
                                                        dir="auto"
                                                    >
                                                        {row.tenant}
                                                    </Link>
                                                )}
                                            </td>
                                            <td className="col-mid">
                                                {row.actor === null ? (
                                                    <span className="cell-muted">—</span>
                                                ) : (
                                                    <span dir="auto">{row.actor}</span>
                                                )}
                                            </td>
                                            <td
                                                className="mono"
                                                style={{ fontSize: 11.5, textAlign: 'end' }}
                                                title={formatDateTime(row.createdAt)}
                                            >
                                                {formatRelative(row.createdAt)}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>

                        <Paginator page={page} noun="change" />
                    </>
                )}
            </div>
        </div>
    );
}
