import { Link } from '@inertiajs/react';
import { CircleCheckBig, Users } from 'lucide-react';

import { DistributionBars, type DistributionRow } from '@/Components/data/DistributionBars';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';

import { Paginator } from '@/Components/data/Paginator';
import { TrendCard } from '@/Components/data/TrendCard';
import { usePagination } from '@/hooks/usePagination';
import { formatDateTime, formatRelative } from '@/lib/dates';
import type { HealthAdoption as HealthAdoptionPayload } from '@/types';

/** Clients per page in the seat-usage breakdown (rule 11). */
const BAR_PAGE_SIZE = 8;

/** Dormant clients shown before the list becomes a window. */
const DORMANT_PAGE_SIZE = 5;

/**
 * Seat adoption — how many of the logins the portfolio has provisioned are actually used.
 *
 * This is the one fact on the page that exists nowhere else in the product, and the only one that
 * is commercial rather than operational. A client paying for forty seats where three people sign in
 * is a renewal conversation the firm should be having before the client has it first. Until now the
 * column that answers it was declared and never written.
 *
 * **The zero-versus-unmeasured problem.** `active_users_30d` defaults to `0`, so on its own it
 * cannot tell *measured and idle* apart from *never measured* — and the naive version of this panel
 * would have reported every live client as dormant on its first morning. The server resolves it
 * with a consistency check rather than a guess: a client whose workspace was demonstrably used
 * inside the window while its active-seat count reads zero is a contradiction, so it is excluded
 * from the rate and the dormant list and counted openly as unmeasured. That count falls to zero on
 * its own once the rollup has run with the collector in place.
 *
 * A client with no seats at all is left out of the bars entirely — a bar at 0% would read as a
 * client ignoring a product nobody can log into, and "no login issued" and "logins ignored" are
 * different facts (rule 5).
 */
export function HealthAdoption({ adoption }: { adoption: HealthAdoptionPayload }) {
    const dormantPage = usePagination(adoption.dormant, DORMANT_PAGE_SIZE);
    const barPage = usePagination(adoption.bars, BAR_PAGE_SIZE);

    // The server sends `null` for "no tone"; `DistributionRow`'s key is optional, which is not the
    // same type. Mapped here rather than loosening the shared component's contract.
    const rows: DistributionRow[] = barPage.visible.map((bar) => ({
        label: bar.label,
        meta: bar.meta,
        percent: bar.percent,
        tone: bar.tone ?? undefined,
    }));

    if (adoption.measured === 0) {
        return (
            <div className="card">
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <Users />
                            </span>
                            Seats in use
                        </div>
                    </div>
                </div>
                <div className="card-body">
                    <EmptyPanel
                        icon={Users}
                        title="Not measured yet"
                        description="Sign-in activity is collected by the hourly rollup. This fills in after its first run — reporting zero active seats now would be a column default, not a measurement."
                        inset
                    />
                </div>
            </div>
        );
    }

    return (
        <>
            <div className="kpi-grid one">
                <TrendCard
                    label="SEATS IN USE"
                    card={adoption.card}
                    icon={Users}
                    tone="primary"
                    percent
                    href="/organizations"
                    footer={
                        <>
                            {/* The label alone reads as jargon, so the supporting line defines the
                                term rather than restating the number: a "seat" is a user account
                                inside a client's workspace, and it is "in use" if that person
                                signed in during the window. Rule 6 — a figure needs a denominator;
                                a coined term needs a definition with it. */}
                            <span className="strong">{adoption.active}</span> of{' '}
                            <span className="strong">{adoption.seats}</span> user accounts across
                            every client signed in at least once in {adoption.windowDays} days
                            {adoption.dormant.length > 0 && (
                                <>
                                    <span className="sep">·</span>
                                    <span className="strong">{adoption.dormant.length}</span>{' '}
                                    {adoption.dormant.length === 1 ? 'client' : 'clients'} with
                                    nobody signing in
                                </>
                            )}
                        </>
                    }
                />
            </div>

            <div className="card">
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <Users />
                            </span>
                            Seat usage by client
                        </div>
                        <div className="subtitle">
                            How many of each client&rsquo;s user accounts actually signed in during
                            the last {adoption.windowDays} days. Lowest first — the clients whose
                            renewal conversation starts earliest.
                        </div>
                    </div>
                </div>

                <div className="card-body">
                    {adoption.dormant.length === 0 ? (
                        // Rule 14: the all-clear said out loud.
                        <div className="note ok">
                            <CircleCheckBig aria-hidden />
                            <div>
                                Every live client has had somebody sign in during the last{' '}
                                {adoption.windowDays} days.
                            </div>
                        </div>
                    ) : (
                        <>
                            <div className="section-head" style={{ marginBottom: 4 }}>
                                <span className="sh-title" style={{ fontSize: 12.5 }}>
                                    Live, with nobody signing in
                                </span>
                                <span className="type-tag">{adoption.dormant.length}</span>
                            </div>

                            {dormantPage.visible.map((client) => (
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
                                            {client.users} {client.users === 1 ? 'seat' : 'seats'}{' '}
                                            issued ·{' '}
                                            {client.lastActivityAt === null
                                                ? 'never used'
                                                : `last used ${formatRelative(client.lastActivityAt)}`}
                                        </div>
                                    </div>
                                    <span
                                        className="status-pill st-pending"
                                        title={
                                            client.lastActivityAt === null
                                                ? 'No recorded activity'
                                                : formatDateTime(client.lastActivityAt)
                                        }
                                    >
                                        <span className="dot" aria-hidden />
                                        {client.daysQuiet === null
                                            ? 'Never'
                                            : `${client.daysQuiet} ${client.daysQuiet === 1 ? 'day' : 'days'}`}
                                    </span>
                                </Link>
                            ))}

                            <Paginator page={dormantPage} noun="client" />
                        </>
                    )}

                    {rows.length > 0 && (
                        <>
                            <div
                                className="section-head"
                                style={{ marginTop: 16, marginBottom: 10 }}
                            >
                                <span className="sh-title" style={{ fontSize: 12.5 }}>
                                    Share of seats used
                                </span>
                            </div>

                            <DistributionBars rows={rows} />
                            <Paginator page={barPage} noun="client" />
                        </>
                    )}

                    {/* Rule 15: an explanation only where the figure would otherwise mislead. Both
                        of these change what the numbers above mean. */}
                    <div className="kpi-foot">
                        Counted over {adoption.windowDays} days across{' '}
                        <span className="strong">{adoption.measured}</span>{' '}
                        {adoption.measured === 1 ? 'client' : 'clients'}. Clients with no seats
                        issued are left out — nobody has been given a login, which is not the same
                        as ignoring one.
                        {adoption.unmeasured > 0 && (
                            <>
                                {' '}
                                <span className="strong">{adoption.unmeasured}</span> more{' '}
                                {adoption.unmeasured === 1 ? 'is' : 'are'} awaiting their first
                                measured rollup and are excluded rather than counted as idle.
                            </>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
