import { Link } from '@inertiajs/react';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { SearchX, TriangleAlert } from 'lucide-react';
import { useMemo, useState } from 'react';

import { Sparkline } from '@/Components/charts/Sparkline';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { Paginator } from '@/Components/data/Paginator';
import { SortableHeader, type Sort } from '@/Components/data/SortableHeader';
import { OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';
import { usePagination } from '@/hooks/usePagination';
import { formatDate, formatDateTime, formatRelative } from '@/lib/dates';
import type { PlatformOrgHealth } from '@/types';

type SortKey = 'name' | 'users' | 'open' | 'overdue' | 'closure' | 'activity';

/**
 * Rows per page. The panel is a summary, and five is what fits before it stops summarising and
 * starts being the Organizations page it links to.
 */
const PAGE_SIZE = 5;

/* The account-state dot now lives in `OrgAvatar`, which every surface that draws a
   client's mark goes through — the mapping was duplicated across four files. */

/**
 * The Console's real content: one row per client, carrying everything a consultant needs before
 * deciding who to call.
 *
 * ## Why it is full width
 *
 * It started in a two-thirds column and had to shed columns to fit, which is backwards — this is
 * the densest, most-read thing on the page, so the page should give way to it, not the other way
 * round. At full width it carries the client's systems, both findings figures, the closure rate and
 * who is covering them, and still closes with a **portfolio totals row**: the per-client detail and
 * the whole-portfolio figure in one glance, which is the entire argument for a table over a list.
 *
 * ## How it stays responsive
 *
 * A wide table can scroll sideways or shed columns. Scrolling turns a scannable list into one you
 * have to drag, so this sheds — `col-wide` goes below 1600px, `col-mid` below 1330px, in reverse
 * order of how much the fact matters when triaging. Everything dropped is one click away on the
 * organization's profile, and `.table-scroll` remains the fallback below the last breakpoint.
 *
 * Sorting is client-side over the rows already loaded, consistent with every other Console index,
 * and defaults to **overdue descending** because that is the order the portfolio should be worked.
 * Zero is rendered muted throughout: a table where every number is equally black makes the reader
 * find the non-zero ones, which is work the table should have done.
 */
export function PlatformHealthTable({ rows }: { rows: PlatformOrgHealth[] }) {
    const [sort, setSort] = useState<Sort<SortKey>>({ key: 'overdue', dir: 'desc' });

    const sorted = useMemo(() => {
        const direction = sort.dir === 'asc' ? 1 : -1;

        return [...rows].sort((a, b) => {
            switch (sort.key) {
                case 'users':
                    return (a.users - b.users) * direction;
                case 'open':
                    return (a.openFindings - b.openFindings) * direction;
                case 'overdue':
                    // Ties on overdue are broken by open findings, so the default view puts the
                    // client carrying the most work first rather than in arbitrary order.
                    return (
                        (a.overdueFindings - b.overdueFindings || a.openFindings - b.openFindings) *
                        direction
                    );
                case 'closure':
                    // A client with no findings has no closure rate. It sorts below 0%, because
                    // "nothing to close" is not an achievement and should not top the column.
                    return ((a.closureRate ?? -1) - (b.closureRate ?? -1)) * direction;
                case 'activity':
                    return (a.lastActivity ?? '').localeCompare(b.lastActivity ?? '') * direction;
                default:
                    return a.name.localeCompare(b.name) * direction;
            }
        });
    }, [rows, sort]);

    // Portfolio totals, from the same rows the table is showing. The closure average counts only
    // clients that actually have findings — including the others would dilute it toward zero and
    // make a healthy portfolio look like a failing one.
    const totals = useMemo(() => {
        const rated = rows.filter(
            (org) => org.closureRate !== null && (org.openFindings > 0 || org.closureRate > 0),
        );

        return {
            users: rows.reduce((sum, org) => sum + org.users, 0),
            open: rows.reduce((sum, org) => sum + org.openFindings, 0),
            overdue: rows.reduce((sum, org) => sum + org.overdueFindings, 0),
            closure:
                rated.length === 0
                    ? null
                    : Math.round(
                          (rated.reduce((sum, org) => sum + (org.closureRate ?? 0), 0) /
                              rated.length) *
                              10,
                      ) / 10,
            unassigned: rows.filter((org) => org.consultants.length === 0).length,
        };
    }, [rows]);

    const page = usePagination(sorted, PAGE_SIZE);

    function toggleSort(key: SortKey) {
        // Re-sorting rebuilds the whole order, so staying on page 3 would land the reader in the
        // middle of a list they have just reordered. Send them back to the top of the new one.
        page.goTo(1);
        setSort((previous) =>
            previous.key === key
                ? { key, dir: previous.dir === 'asc' ? 'desc' : 'asc' }
                : { key, dir: key === 'name' ? 'asc' : 'desc' },
        );
    }

    if (rows.length === 0) {
        return (
            <EmptyPanel
                inset
                icon={SearchX}
                title="No organizations in scope"
                description="Once a client is onboarded — or assigned to you — its health appears here."
            />
        );
    }

    return (
        <>
            <div className="table-scroll">
                <table className="data-table">
                    <thead>
                        <tr>
                            <SortableHeader
                                label="Organization"
                                sortKey="name"
                                sort={sort}
                                onSort={toggleSort}
                            />
                            <th className="col-wide" style={{ width: 156 }}>
                                Systems
                            </th>
                            <th style={{ width: 108 }}>Status</th>
                            <th className="col-mid" style={{ width: 112 }}>
                                Setup
                            </th>
                            <SortableHeader
                                label="Users"
                                sortKey="users"
                                sort={sort}
                                onSort={toggleSort}
                                width={132}
                            />
                            <SortableHeader
                                label="Open"
                                sortKey="open"
                                sort={sort}
                                onSort={toggleSort}
                                width={80}
                            />
                            <SortableHeader
                                label="Overdue"
                                sortKey="overdue"
                                sort={sort}
                                onSort={toggleSort}
                                width={98}
                            />
                            <SortableHeader
                                label="Closure"
                                sortKey="closure"
                                sort={sort}
                                onSort={toggleSort}
                                width={118}
                            />
                            <SortableHeader
                                label="Last activity"
                                sortKey="activity"
                                sort={sort}
                                onSort={toggleSort}
                                width={124}
                            />
                            <th className="col-mid" style={{ width: 150 }}>
                                Consultant
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        {page.visible.map((org) => (
                            <tr key={org.id}>
                                <td>
                                    <div className="cell-person">
                                        <OrgAvatar
                                            name={org.name}
                                            status={org.status}
                                            slug={org.slug}
                                        />
                                        <div className="min-w-0">
                                            {/* `dir="auto"` isolates the run: client names are Arabic in
                                            production and an un-isolated RTL name inside an LTR row
                                            drags neighbouring punctuation to the wrong end. */}
                                            <Link
                                                href={`/organizations/${org.slug}`}
                                                className="cell-name"
                                                dir="auto"
                                            >
                                                {org.name}
                                            </Link>
                                            <div className="cell-role mono">
                                                {org.slug}
                                                {org.onboardedAt !== null && (
                                                    <span className="cell-muted">
                                                        {' · since '}
                                                        {formatDate(org.onboardedAt)}
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td className="col-wide">
                                    {org.standards.length === 0 ? (
                                        <span className="cell-muted">None chosen</span>
                                    ) : (
                                        <>
                                            <span className="tag">{org.standards[0]}</span>
                                            {org.standards.length > 1 && (
                                                <span className="tag more">
                                                    +{org.standards.length - 1}
                                                </span>
                                            )}
                                        </>
                                    )}
                                </td>

                                <td>
                                    <OrgStatusBadge status={org.status} />
                                </td>

                                <td className="col-mid">
                                    {org.setupCompleted ? (
                                        <span className="status-pill st-active">
                                            <span className="dot" aria-hidden />
                                            Complete
                                        </span>
                                    ) : (
                                        <span className="status-pill st-pending">
                                            <span className="dot" aria-hidden />
                                            In setup
                                        </span>
                                    )}
                                </td>

                                <td>
                                    <div className="flex items-center gap-2">
                                        <span
                                            className={`cell-count${org.users === 0 ? ' zero' : ''}`}
                                        >
                                            {org.users}
                                        </span>
                                        {org.sparkline.length >= 2 && (
                                            <Sparkline
                                                data={org.sparkline}
                                                className="cell-spark"
                                            />
                                        )}
                                    </div>
                                </td>

                                <td>
                                    <span
                                        className={`cell-count${org.openFindings === 0 ? ' zero' : ''}`}
                                    >
                                        {org.openFindings}
                                    </span>
                                </td>

                                <td>
                                    {org.overdueFindings > 0 ? (
                                        <span className="inline-flex items-center gap-1.5">
                                            <TriangleAlert
                                                aria-hidden
                                                style={{
                                                    width: 13,
                                                    height: 13,
                                                    color: 'var(--danger)',
                                                }}
                                            />
                                            <span className="cell-count bad">
                                                {org.overdueFindings}
                                            </span>
                                        </span>
                                    ) : (
                                        <span className="cell-count zero">0</span>
                                    )}
                                </td>

                                <td>
                                    <ClosureCell
                                        rate={org.closureRate}
                                        hasFindings={
                                            org.openFindings > 0 || (org.closureRate ?? 0) > 0
                                        }
                                    />
                                </td>

                                <td>
                                    {/* Relative to scan, absolute on hover — the reader wants "is this
                                    client quiet?", not a timestamp, but can still get the timestamp. */}
                                    <span
                                        className="cell-muted"
                                        title={formatDateTime(org.lastActivity)}
                                    >
                                        {formatRelative(org.lastActivity)}
                                    </span>
                                </td>

                                <td className="col-mid">
                                    {org.consultants.length === 0 ? (
                                        // Uncovered is a service-delivery failure, so it is stated in the
                                        // row rather than left as an absence the reader has to notice.
                                        <span className="status-pill st-pending">
                                            <span className="dot" aria-hidden />
                                            Unassigned
                                        </span>
                                    ) : (
                                        <span className="cell-muted">
                                            {org.consultants[0]}
                                            {org.consultants.length > 1 && (
                                                <span className="tag more">
                                                    +{org.consultants.length - 1}
                                                </span>
                                            )}
                                        </span>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>

                    <tfoot>
                        <tr>
                            <td>
                                {/* Totals are of the WHOLE scope, not the visible page — a footer that
                                only summed five rows would be a different, less useful number. */}
                                <span className="tf-label">
                                    All{' '}
                                    {rows.length === 1
                                        ? '1 organization'
                                        : `${rows.length} organizations`}
                                </span>
                            </td>
                            <td className="col-wide" />
                            <td />
                            <td className="col-mid" />
                            <td>
                                <span className={`tf-value${totals.users === 0 ? ' zero' : ''}`}>
                                    {totals.users}
                                </span>
                            </td>
                            <td>
                                <span className={`tf-value${totals.open === 0 ? ' zero' : ''}`}>
                                    {totals.open}
                                </span>
                            </td>
                            <td>
                                <span
                                    className={`tf-value${totals.overdue === 0 ? ' zero' : ' bad'}`}
                                >
                                    {totals.overdue}
                                </span>
                            </td>
                            <td>
                                {totals.closure === null ? (
                                    <span className="tf-value zero">—</span>
                                ) : (
                                    <span
                                        className="tf-value"
                                        title="Averaged over clients that have findings"
                                    >
                                        {totals.closure}%
                                    </span>
                                )}
                            </td>
                            <td />
                            <td className="col-mid">
                                {totals.unassigned > 0 && (
                                    <span className="cell-muted">
                                        {totals.unassigned} unassigned
                                    </span>
                                )}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <Paginator
                page={page}
                noun="organization"
                action={
                    <Link href="/organizations" className="type-tag">
                        Open the full list
                    </Link>
                }
            />
        </>
    );
}

/**
 * Closure rate with the bar it describes. A percentage alone makes the reader compare numbers
 * across rows; the bar lets them compare shapes down a column.
 *
 * A client with no findings at all gets an em dash, not 0% — "nothing to close" and "closed
 * nothing" are opposite facts and must not render the same.
 */
function ClosureCell({ rate, hasFindings }: { rate: number | null; hasFindings: boolean }) {
    if (rate === null || !hasFindings) {
        return (
            <div className="cell-rate none" title="No findings recorded yet">
                <span className="rv">—</span>
            </div>
        );
    }

    return (
        <div className="cell-rate">
            <span className="rv">{rate}%</span>
            <span className="rt" aria-hidden>
                <span style={{ width: `${Math.max(0, Math.min(100, rate))}%` }} />
            </span>
        </div>
    );
}
