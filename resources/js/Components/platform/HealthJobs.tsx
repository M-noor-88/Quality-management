import { CircleCheckBig, CircleSlash, Cog, TriangleAlert } from 'lucide-react';

import { Paginator } from '@/Components/data/Paginator';
import { usePagination } from '@/hooks/usePagination';
import { formatDateTime, formatRelative } from '@/lib/dates';
import type { HealthJobs as HealthJobsPayload } from '@/types';

/** Failure groups shown before the list becomes a window onto a longer one (rule 11). */
const PAGE_SIZE = 4;

/**
 * Background jobs — the panel that explains *why* the data above froze.
 *
 * On the production host one system cron drives `schedule:run`, which in turn fires both the hourly
 * rollup and a short-lived `queue:work --stop-when-empty`. That single point of failure is the
 * reason this panel sits directly beneath data freshness: a stale rollup **with** a rising queue is
 * a dead cron, while failures **with** a fresh rollup are one broken job. The pair distinguishes
 * them; neither number does on its own.
 *
 * Failures are grouped by job class (rule 13). Twelve failures of one job is one broken job, and
 * twelve near-identical rows read as twelve problems.
 *
 * Queue depth is the one figure on this page that comes from outside PostgreSQL, so it is allowed
 * to be **unavailable** and says so rather than rendering a misleading `0`. A health page that goes
 * down with the thing it monitors is worse than no health page.
 */
export function HealthJobs({ jobs }: { jobs: HealthJobsPayload }) {
    const page = usePagination(jobs.groups, PAGE_SIZE);

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <Cog />
                        </span>
                        Background jobs
                    </div>
                    <div className="subtitle">
                        The rollup above, activity reminders and every queued task run through here.
                    </div>
                </div>
                <span className="type-tag">{jobs.connection}</span>
            </div>

            <div className="card-body">
                {jobs.failedRecent > 0 && (
                    <div className="note danger">
                        <TriangleAlert aria-hidden />
                        <div>
                            <b>
                                {jobs.failedRecent} {jobs.failedRecent === 1 ? 'job' : 'jobs'}
                            </b>{' '}
                            failed in the last {jobs.windowHours} hours. Whatever they were meant to
                            do did not happen.
                        </div>
                    </div>
                )}

                {jobs.failedRecent === 0 && jobs.failed > 0 && (
                    <div className="note warn">
                        <CircleSlash aria-hidden />
                        <div>
                            {jobs.failed} old {jobs.failed === 1 ? 'failure is' : 'failures are'}{' '}
                            still on record, none in the last {jobs.windowHours} hours. Worth
                            reading once, then clearing with{' '}
                            <span className="mono">queue:flush</span>.
                        </div>
                    </div>
                )}

                <dl className="health-facts">
                    <div>
                        <dt>Waiting to run</dt>
                        {/* Rule 5: unavailable and zero are different facts. A queue we could not
                            reach must not render as an empty one. */}
                        <dd className={jobs.depth === null ? 'is-muted' : undefined}>
                            {jobs.depth === null ? 'Unavailable' : jobs.depth}
                        </dd>
                    </div>
                    <div>
                        <dt>Failed, all time</dt>
                        <dd className={jobs.failed === 0 ? 'is-muted' : undefined}>
                            {jobs.failed === 0 ? 'None' : jobs.failed}
                        </dd>
                    </div>
                    <div>
                        <dt>Last {jobs.windowHours} hours</dt>
                        <dd className={jobs.failedRecent === 0 ? 'is-muted' : undefined}>
                            {jobs.failedRecent === 0 ? 'None' : jobs.failedRecent}
                        </dd>
                    </div>
                    <div>
                        <dt>Newest failure</dt>
                        <dd className={jobs.newestFailureAt === null ? 'is-muted' : undefined}>
                            {jobs.newestFailureAt === null ? (
                                '—'
                            ) : (
                                <span title={formatDateTime(jobs.newestFailureAt)}>
                                    {formatRelative(jobs.newestFailureAt)}
                                </span>
                            )}
                        </dd>
                    </div>
                </dl>

                {jobs.depth === null && (
                    <div className="kpi-foot">
                        The <span className="mono">{jobs.connection}</span> queue backend could not
                        be reached, so depth is unknown. Failure counts come from the database and
                        are unaffected.
                    </div>
                )}

                {/* Rule 14: the all-clear said out loud. */}
                {jobs.groups.length === 0 ? (
                    <div className="note ok">
                        <CircleCheckBig aria-hidden />
                        <div>
                            No job has ever failed
                            {jobs.depth === 0 ? ' and the queue is empty.' : '.'}
                        </div>
                    </div>
                ) : (
                    <>
                        <div className="section-head" style={{ marginTop: 14, marginBottom: 4 }}>
                            <span className="sh-title" style={{ fontSize: 12.5 }}>
                                Failures by job
                            </span>
                            <span className="type-tag">{jobs.groups.length}</span>
                        </div>

                        {page.visible.map((group) => (
                            <div className="list-link list-static" key={group.job}>
                                <div className="sq-ic danger" aria-hidden>
                                    <TriangleAlert />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">{group.job}</div>
                                    <div className="lr-sub">
                                        <span className="mono">{group.queue}</span> queue · newest{' '}
                                        <span title={formatDateTime(group.newestAt)}>
                                            {formatRelative(group.newestAt)}
                                        </span>
                                    </div>
                                    <div className="health-trace">{group.message}</div>
                                </div>
                                {/* Rule 13: the run collapsed into one row, with its size on it. */}
                                <span className="status-pill st-rejected">
                                    <span className="dot" aria-hidden />×{group.count}
                                </span>
                            </div>
                        ))}

                        <Paginator page={page} noun="job" />
                    </>
                )}
            </div>
        </div>
    );
}
