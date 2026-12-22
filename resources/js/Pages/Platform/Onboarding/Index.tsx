import { Head, Link } from '@inertiajs/react';
import {
    CircleCheckBig,
    Clock,
    Info,
    Plus,
    Rocket,
    ServerCog,
    TriangleAlert,
    UserPlus,
    Users,
    Wrench,
} from 'lucide-react';
import { useMemo } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate, formatDateTime, formatRelative } from '@/lib/dates';
import type { OnboardingStage, PipelineRow, PlatformPipeline } from '@/types';

interface OnboardingIndexProps {
    pipeline: PlatformPipeline;
    isSuperAdmin: boolean;
}

interface StageSpec {
    key: OnboardingStage;
    title: string;
    /** What this stage means and, crucially, what unsticks it. */
    description: string;
    dot: string;
    /** Shown in the column when it holds nobody. */
    empty: string;
}

/**
 * The four stages, in the order a client moves through them.
 *
 * Each is derived from state the rollup already records — see PlatformAnalyticsData::pipelineRow.
 * There is no `stage` column, no state machine and no new writes: this page reads the same numbers
 * the dashboard reads and arranges them by where the client has got to.
 */
const STAGES: StageSpec[] = [
    {
        key: 'provisioning',
        title: 'Provisioning',
        // What this stage actually is: a client with **no `platform_metrics` row at all**. The
        // hourly rollup writes that row, so a client sits here from the moment onboarding queues
        // its schema until the next run sees it — usually under an hour.
        //
        // The honest caveat is that the same state also means *provisioning failed*: a job that
        // died leaves exactly the same absence as one that has not run yet, and nothing
        // distinguishes them except how long it has been. Hence the second sentence, and why a
        // card here goes `stalled` on age like every other stage.
        description:
            'Workspace queued, and the hourly rollup has not reported on it yet. Normally clears within the hour — longer than that usually means provisioning failed rather than that it is still running.',
        dot: 'var(--info)',
        empty: 'Nothing is mid-provision.',
    },
    {
        key: 'awaiting_admin',
        title: 'Awaiting admin',
        description: 'Workspace is ready but has no users — nobody can sign in yet.',
        dot: 'var(--warn)',
        empty: 'Every workspace has at least one user.',
    },
    {
        key: 'building',
        title: 'Building the system',
        description: 'Users are in and working through setup: standards, processes, fields.',
        dot: 'var(--primary)',
        empty: 'Nobody is mid-setup.',
    },
    {
        key: 'live',
        title: 'Live',
        description: 'Setup finished. The client is running its quality system.',
        dot: 'var(--ok)',
        empty: 'No client has finished setup yet.',
    },
];

/** How many live clients the last column shows before deferring to the Organizations list. */
const LIVE_VISIBLE = 6;

/**
 * The onboarding pipeline.
 *
 * Onboarding is the phase the firm is paid for and the phase where a client goes quiet — yet until
 * now a new organization simply appeared in the Organizations list marked "In setup", and nothing
 * told anyone it had been sitting there for three weeks. That fact is the entire reason this page
 * exists, so it is what the page is built around.
 *
 * This is the one Console page that is deliberately **not** a table. The question is "where is
 * everyone stuck", which is a shape, not a list: four columns answer it at a glance and a sorted
 * table does not.
 *
 * Read-only, and every field comes from the existing hourly rollup — no new query, no new column.
 */
export default function Index({ pipeline, isSuperAdmin }: OnboardingIndexProps) {
    const { rows, stalledAfterDays, refreshedAt } = pipeline;

    const byStage = useMemo(() => {
        const grouped = new Map<OnboardingStage, PipelineRow[]>(
            STAGES.map((stage) => [stage.key, [] as PipelineRow[]]),
        );

        // Rows arrive oldest-first, which is the order that matters everywhere but "Live" —
        // the client waiting longest is the one to chase. Live reads better newest-first.
        for (const row of rows) {
            grouped.get(row.stage)?.push(row);
        }
        grouped.set('live', [...(grouped.get('live') ?? [])].reverse());

        return grouped;
    }, [rows]);

    const inProgress = rows.filter((row) => row.stage !== 'live');
    const stalled = inProgress.filter((row) => row.stalled);

    return (
        <PlatformLayout breadcrumbs={[{ label: 'Onboarding' }]}>
            <Head title="Onboarding" />

            <div className="page-title-row fade-up">
                <div>
                    <div className="page-title">Onboarding</div>
                    <div className="page-subtitle">
                        Every client that has not yet reached a working quality system, on the stage
                        it has actually got to — and how long it has been waiting.
                    </div>
                </div>
                {isSuperAdmin && (
                    <div className="page-actions">
                        <Link className="btn-add" href="/organizations/create">
                            <Plus aria-hidden /> Onboard organization
                        </Link>
                    </div>
                )}
            </div>

            {/* The headline is not a count of clients — it is a count of clients who have waited
                too long. That is the only number on this page worth acting on. */}
            {rows.length > 0 &&
                (stalled.length === 0 ? (
                    <div className="queue-clear">
                        <CircleCheckBig aria-hidden />
                        <span>
                            {inProgress.length === 0
                                ? 'Every client has finished setup.'
                                : `${inProgress.length} ${inProgress.length === 1 ? 'client is' : 'clients are'} still onboarding, none of them longer than ${stalledAfterDays} days.`}
                        </span>
                    </div>
                ) : (
                    <div className="note warn" style={{ marginBottom: 16 }}>
                        <TriangleAlert aria-hidden />
                        <div>
                            <b>
                                {stalled.length}{' '}
                                {stalled.length === 1 ? 'client has' : 'clients have'} been
                                onboarding for more than {stalledAfterDays} days
                            </b>{' '}
                            — {stalled.map((row) => row.name).join(', ')}. A client that stalls here
                            rarely restarts on its own.
                        </div>
                    </div>
                ))}

            {rows.length === 0 ? (
                <EmptyPanel
                    icon={Rocket}
                    title="No clients in scope"
                    description="Onboard your first client to provision its workspace and start building its quality system."
                    action={
                        isSuperAdmin && (
                            <Link className="btn-add" href="/organizations/create">
                                <Plus aria-hidden /> Onboard organization
                            </Link>
                        )
                    }
                />
            ) : (
                <div className="pipeline">
                    {STAGES.map((stage) => (
                        <StageColumn
                            key={stage.key}
                            stage={stage}
                            rows={byStage.get(stage.key) ?? []}
                            stalledAfterDays={stalledAfterDays}
                        />
                    ))}
                </div>
            )}

            <div className="kpi-foot" style={{ borderTop: 0, marginTop: 18, paddingTop: 0 }}>
                <Info aria-hidden style={{ width: 13, height: 13 }} />
                Stages are derived from the hourly portfolio rollup — nothing timestamps a stage
                change, so each card shows <span className="strong">days since onboarding</span>,
                not days in its current stage.
                {refreshedAt !== null && (
                    <>
                        <span className="sep">·</span>
                        Last refreshed <span className="mono">{formatDateTime(refreshedAt)}</span>
                    </>
                )}
            </div>
        </PlatformLayout>
    );
}

function StageColumn({
    stage,
    rows,
    stalledAfterDays,
}: {
    stage: StageSpec;
    rows: PipelineRow[];
    stalledAfterDays: number;
}) {
    const capped = stage.key === 'live' ? rows.slice(0, LIVE_VISIBLE) : rows;

    return (
        <section className="pipe-col" aria-label={stage.title}>
            <div className="pipe-head">
                <span className="pdot" style={{ background: stage.dot }} aria-hidden />
                <span className="pt">{stage.title}</span>
                <span className="pc">{rows.length}</span>
            </div>
            <p className="pipe-desc">{stage.description}</p>

            {capped.length === 0 ? (
                <div className="pipe-empty">{stage.empty}</div>
            ) : (
                <div className="pipe-cards">
                    {capped.map((row) => (
                        <PipelineCard key={row.id} row={row} stalledAfterDays={stalledAfterDays} />
                    ))}
                </div>
            )}

            {/* The Live column is a reassurance, not a work list — it does not need to be complete. */}
            {stage.key === 'live' && rows.length > capped.length && (
                <div className="field-hint" style={{ marginTop: 10, textAlign: 'center' }}>
                    and {rows.length - capped.length} more ·{' '}
                    <Link href="/organizations">See all</Link>
                </div>
            )}
        </section>
    );
}

function PipelineCard({ row, stalledAfterDays }: { row: PipelineRow; stalledAfterDays: number }) {
    const StageIcon =
        row.stage === 'provisioning'
            ? ServerCog
            : row.stage === 'awaiting_admin'
              ? UserPlus
              : row.stage === 'building'
                ? Wrench
                : CircleCheckBig;

    const standards =
        row.standards.length > 0
            ? row.standards
            : row.primaryStandard === null
              ? []
              : [row.primaryStandard];

    return (
        <Link
            className={`pipe-card${row.stalled ? ' stalled' : ''}`}
            href={`/organizations/${row.slug}`}
            title={
                row.onboardedAt === null ? undefined : `Onboarded ${formatDate(row.onboardedAt)}`
            }
        >
            <div className="pipe-id">
                <OrgAvatar name={row.name} status={row.status} slug={row.slug} />
                <div className="min-w-0">
                    <div className="pn" dir="auto">
                        {row.name}
                    </div>
                    <div className="pslug">{row.slug}</div>
                </div>
            </div>

            <div className="pipe-meta">
                <span className={`m${row.stalled ? ' warn' : ''}`}>
                    <Clock aria-hidden />
                    {row.daysSinceOnboarding === null
                        ? 'date unknown'
                        : row.daysSinceOnboarding === 0
                          ? 'onboarded today'
                          : `${row.daysSinceOnboarding}d since onboarding`}
                </span>

                {row.stage !== 'live' && (
                    <span className="m">
                        <Users aria-hidden />
                        {row.users === 0
                            ? 'no users'
                            : `${row.users} ${row.users === 1 ? 'user' : 'users'}`}
                    </span>
                )}

                {row.stage === 'live' && (
                    <span className="m">
                        <StageIcon aria-hidden />
                        {row.lastActivity === null
                            ? 'no activity yet'
                            : formatRelative(row.lastActivity)}
                    </span>
                )}

                {standards.length > 0 && <span className="tag">{standards[0]}</span>}
                {standards.length > 1 && <span className="tag more">+{standards.length - 1}</span>}

                {/* Uncovered matters most here: an unassigned client in the middle of setup has
                    nobody to call when it gets stuck, which is how a client ends up stalled. */}
                {row.consultants.length === 0 && row.stage !== 'live' && (
                    <span className="m warn">
                        <TriangleAlert aria-hidden />
                        unassigned
                    </span>
                )}
            </div>

            {row.stalled && (
                <div className="pipe-meta" style={{ borderTop: 0, paddingTop: 0, marginTop: 6 }}>
                    <span className="m warn">
                        <TriangleAlert aria-hidden />
                        stalled — over {stalledAfterDays} days
                    </span>
                </div>
            )}
        </Link>
    );
}
