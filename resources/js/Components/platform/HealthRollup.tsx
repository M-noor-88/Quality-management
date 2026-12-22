import { Link } from '@inertiajs/react';
import { CircleCheckBig, Clock, DatabaseZap, RefreshCw, TriangleAlert } from 'lucide-react';

import { Paginator } from '@/Components/data/Paginator';
import { usePagination } from '@/hooks/usePagination';
import { formatDateTime, formatRelative } from '@/lib/dates';
import type { HealthRollup as HealthRollupPayload } from '@/types';

/** Rows per gap list before it becomes a window onto a longer one (rule 11). */
const PAGE_SIZE = 5;

/**
 * Rollup freshness — the panel every other figure in the Console depends on.
 *
 * The hourly job denormalizes each client's schema into central `platform_metrics`; the dashboard,
 * Coverage, Onboarding and Organizations all read that table and nothing else. If the job stops,
 * none of those pages error — they keep rendering the last numbers it wrote, indefinitely. This
 * panel is the only place that says so.
 *
 * It separates two failures that need different responses:
 *
 *  - **the job stopped** — one age, portfolio-wide, fixed on the server;
 *  - **one client is behind** — measured against the *newest run*, not against now. If the cron
 *    died, every client is equally stale and none is individually at fault; comparing each against
 *    the clock would list the whole portfolio and bury the one row that genuinely broke.
 *
 * A client provisioned since the last run is `pending`, not skipped — otherwise every onboarding
 * would raise a false alarm for its first hour.
 */
export function HealthRollup({
    rollup,
    onRefresh,
    refreshing,
}: {
    rollup: HealthRollupPayload;
    onRefresh: () => void;
    refreshing: boolean;
}) {
    const stalePage = usePagination(rollup.stale, PAGE_SIZE);
    const missingPage = usePagination(rollup.missing, PAGE_SIZE);
    const clear = rollup.stale.length === 0 && rollup.missing.length === 0;

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <DatabaseZap />
                        </span>
                        Data freshness
                    </div>
                    <div className="subtitle">
                        Every figure in the Console is read from the hourly rollup, not live from
                        the clients. This is when it last ran.
                    </div>
                </div>
                <button
                    type="button"
                    className="type-tag"
                    onClick={onRefresh}
                    disabled={refreshing}
                    title="Run the rollup now instead of waiting for the next scheduled run"
                >
                    <RefreshCw aria-hidden style={{ width: 12, height: 12 }} />{' '}
                    {refreshing ? 'Refreshing…' : 'Refresh now'}
                </button>
            </div>

            <div className="card-body">
                {rollup.state === 'down' && (
                    <div className="note danger">
                        <TriangleAlert aria-hidden />
                        <div>
                            {rollup.ageMinutes === null ? (
                                <>
                                    The rollup has <b>never completed</b>. Every figure in the
                                    Console is a column default, not a measurement.
                                </>
                            ) : (
                                <>
                                    The rollup has not completed in{' '}
                                    <b>{formatRelative(rollup.newestAt)}</b>, against an expected{' '}
                                    every {rollup.expectedEveryMinutes} minutes. Every figure in the
                                    Console is frozen at that run. Check that the scheduler cron is
                                    still running on the host.
                                </>
                            )}
                        </div>
                    </div>
                )}

                {rollup.state === 'warn' && (
                    <div className="note warn">
                        <Clock aria-hidden />
                        <div>
                            The last run was <b>{formatRelative(rollup.newestAt)}</b>, past the{' '}
                            {rollup.lateAfterMinutes}-minute mark. One missed run is usually a busy
                            host; two is the scheduler.
                        </div>
                    </div>
                )}

                <dl className="health-facts">
                    <div>
                        <dt>Last completed run</dt>
                        <dd className={rollup.newestAt === null ? 'is-muted' : undefined}>
                            {rollup.newestAt === null ? (
                                'Never'
                            ) : (
                                <span title={formatDateTime(rollup.newestAt)}>
                                    {formatRelative(rollup.newestAt)}
                                </span>
                            )}
                        </dd>
                    </div>
                    <div>
                        <dt>Expected every</dt>
                        <dd>{rollup.expectedEveryMinutes} minutes</dd>
                    </div>
                    <div>
                        <dt>Clients rolled up</dt>
                        {/* Rule 7: the denominator is the whole scope, and it says so. */}
                        <dd>
                            {rollup.rolledUp} of {rollup.clients}
                        </dd>
                    </div>
                    <div>
                        <dt>Awaiting first run</dt>
                        <dd className={rollup.pending === 0 ? 'is-muted' : undefined}>
                            {rollup.pending === 0 ? 'None' : rollup.pending}
                        </dd>
                    </div>
                </dl>

                {/* Rule 14: an all-clear is said out loud. A panel that looks the same on a good day
                    and a bad one stops being read. */}
                {clear && rollup.clients > 0 && rollup.state === 'ok' && (
                    <div className="note ok">
                        <CircleCheckBig aria-hidden />
                        <div>
                            All {rollup.clients} {rollup.clients === 1 ? 'client' : 'clients'} were
                            rolled up in the last run. Every figure in the Console is current.
                        </div>
                    </div>
                )}

                {rollup.missing.length > 0 && (
                    <>
                        <div className="section-head" style={{ marginTop: 14, marginBottom: 4 }}>
                            <span className="sh-title" style={{ fontSize: 12.5 }}>
                                Existed at the last run and was skipped
                            </span>
                            <span className="type-tag">{rollup.missing.length}</span>
                        </div>

                        {missingPage.visible.map((client) => (
                            <Link
                                className="list-link"
                                href={`/organizations/${client.slug}`}
                                key={client.id}
                            >
                                <div className="sq-ic danger" aria-hidden>
                                    <TriangleAlert />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title" dir="auto">
                                        {client.name}
                                    </div>
                                    <div className="lr-sub">
                                        Onboarded {formatRelative(client.createdAt)} · never rolled
                                        up
                                    </div>
                                </div>
                                <span className="status-pill st-rejected">
                                    <span className="dot" aria-hidden />
                                    No data
                                </span>
                            </Link>
                        ))}

                        <Paginator page={missingPage} noun="client" />

                        {/* Rule 15: an explanation only where the figure would otherwise mislead.
                            A skipped client renders everywhere else as a client with nothing on
                            it, which is the reason this list is worth a sentence. */}
                        <div className="kpi-foot">
                            Every read in the rollup falls back to zero when a table is missing, so
                            a skipped client shows up across the Console as one with no users and no
                            findings. Usually its tenant migrations did not finish.
                        </div>
                    </>
                )}

                {rollup.stale.length > 0 && (
                    <>
                        <div
                            className="section-head"
                            style={{
                                marginTop: rollup.missing.length > 0 ? 16 : 14,
                                marginBottom: 4,
                            }}
                        >
                            <span className="sh-title" style={{ fontSize: 12.5 }}>
                                Behind the rest of the portfolio
                            </span>
                            <span className="type-tag">{rollup.stale.length}</span>
                        </div>

                        {stalePage.visible.map((client) => (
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
                                        Last rolled up {formatRelative(client.refreshedAt)}
                                    </div>
                                </div>
                                <span
                                    className="status-pill st-pending"
                                    title={formatDateTime(client.refreshedAt)}
                                >
                                    <span className="dot" aria-hidden />
                                    {minutesBehind(client.minutesBehind)} behind
                                </span>
                            </Link>
                        ))}

                        <Paginator page={stalePage} noun="client" />
                    </>
                )}
            </div>
        </div>
    );
}

/** `40 min` · `3 h` · `2 days` — mirrors the server's own formatting for the signal band. */
function minutesBehind(minutes: number): string {
    if (minutes < 60) {
        return `${minutes} min`;
    }
    if (minutes < 60 * 24) {
        return `${Math.floor(minutes / 60)} h`;
    }

    const days = Math.floor(minutes / (60 * 24));

    return `${days} ${days === 1 ? 'day' : 'days'}`;
}
