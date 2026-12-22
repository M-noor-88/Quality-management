import { Head, Link } from '@inertiajs/react';
import { Building2, CircleAlert, ClipboardCheck, Plus, TriangleAlert, Users } from 'lucide-react';

import { TrendCard } from '@/Components/data/TrendCard';
import { ConsultantLoad } from '@/Components/platform/ConsultantLoad';
import { ManagementSystems } from '@/Components/platform/ManagementSystems';
import { OnboardingSnapshot } from '@/Components/platform/OnboardingSnapshot';
import { PlatformActivityFeed } from '@/Components/platform/PlatformActivityFeed';
import { PlatformQuickActions } from '@/Components/platform/PlatformQuickActions';
import { PlatformHealthTable } from '@/Components/platform/PlatformHealthTable';
import { PlatformNeedsAttention } from '@/Components/platform/PlatformNeedsAttention';
import { PlatformWorkQueue } from '@/Components/platform/PlatformWorkQueue';
import { PortfolioStatusBar } from '@/Components/platform/PortfolioStatusBar';
import { PortfolioTrends } from '@/Components/platform/PortfolioTrends';
import { useLivePoll } from '@/hooks/useLivePoll';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDateTime, today } from '@/lib/dates';
import type { PlatformAnalytics } from '@/types';

interface DashboardProps {
    analytics: PlatformAnalytics;
    isSuperAdmin: boolean;
}

/** Refresh just the portfolio metrics on a gentle interval — the page stays live. */
const LIVE_PROPS = ['analytics'];

/**
 * The Platform Console home.
 *
 * The page answers two questions, in this order: **what needs me today**, and **is the portfolio
 * getting better or worse**. Everything is arranged around that.
 *
 * 1. **Work queue** — the actionable counts, first thing read.
 * 2. **Four trend cards + the status bar** — the figures that move, each with the measured trend
 *    behind it and a supporting line. Cut from eight equal tiles: eight equally-weighted numbers
 *    say none of them matters, and Active/Suspended/Archived were never three facts — they are one
 *    distribution, so they became one proportional bar.
 * 3. **Quick actions** — the things you *start*, as opposed to the places the rail takes you.
 * 4. **Organization health** — the portfolio in detail, at full width and on its own row. It is
 *    the densest, most-read thing here, so the page gives way to it rather than making it shed
 *    columns to fit beside a rail.
 * 5. **Trends + systems | triage + activity** — the long view in the wide column, the triage list
 *    and the team's recent activity in the rail beside it.
 * 6. **Onboarding · Coverage** — how the practice itself is running.
 *
 * Zones 1, 4 and 5 are what stop this being a metrics page: each states a fact *and* the thing to
 * do about it. Everything is server-scoped — a super admin sees the whole portfolio, a consultant
 * only their assigned organizations (R2) — and nothing here is personalizable; see the controller.
 */
export default function Dashboard({ analytics, isSuperAdmin }: DashboardProps) {
    const {
        kpis,
        cards,
        statusMix,
        queue,
        health,
        trends,
        byStandard,
        onboarding,
        coverage,
        activity,
        historyDays,
        refreshedAt,
    } = analytics;

    // Everything that is not yet live. The quick-action shortcut names this number so the button
    // is worth pressing rather than being one more place to go.
    const stillOnboarding =
        onboarding.stages.provisioning +
        onboarding.stages.awaiting_admin +
        onboarding.stages.building;

    useLivePoll(LIVE_PROPS, 30000);

    return (
        <PlatformLayout breadcrumbs={[{ label: 'Dashboard' }]}>
            <Head title="Dashboard" />

            <div className="page-title-row fade-up">
                <div>
                    <div className="page-title">Portfolio</div>
                    <div className="page-subtitle">
                        Every client organization on QMS — how far each has got with its quality
                        system, and the work still open across their workspaces.
                    </div>
                </div>
                {/* One primary CTA only. Refresh moved into the action strip below — the header
                    should carry the page's single most likely action, not a toolbar. */}
                {isSuperAdmin && (
                    <div className="page-actions">
                        <Link className="btn-add" href="/organizations/create">
                            <Plus aria-hidden /> Onboard organization
                        </Link>
                    </div>
                )}
            </div>

            {/* ── 1. What needs a human today ────────────────────────────────────────────── */}
            <PlatformWorkQueue items={queue} />

            {/* ── 2. The figures that move ───────────────────────────────────────────────── */}
            <div className="kpi-grid five">
                <TrendCard
                    label="ORGANIZATIONS"
                    card={cards.organizations}
                    icon={Building2}
                    tone="primary"
                    href="/organizations"
                    footer={
                        <>
                            <span className="strong">{kpis.active}</span> active
                            <span className="sep">·</span>
                            <span className="strong">{kpis.setupCompleted}</span> live on their
                            system
                        </>
                    }
                />
                <TrendCard
                    label="USERS"
                    card={cards.users}
                    icon={Users}
                    tone="info"
                    footer={
                        kpis.organizations === 0 ? (
                            <>No client workspaces yet</>
                        ) : (
                            <>
                                people across the portfolio
                                <span className="sep">·</span>
                                <span className="strong">
                                    {Math.round((kpis.users / kpis.organizations) * 10) / 10}
                                </span>{' '}
                                per client on average
                            </>
                        )
                    }
                />
                <TrendCard
                    label="OPEN FINDINGS"
                    card={cards.openFindings}
                    icon={CircleAlert}
                    tone="info"
                    footer={
                        kpis.openFindings === 0 ? (
                            <>No client is carrying an open finding</>
                        ) : (
                            <>
                                across{' '}
                                <span className="strong">{kpis.clientsWithOpenFindings}</span> of{' '}
                                <span className="strong">{kpis.organizations}</span> clients
                                {kpis.avgClosureRate !== null && (
                                    <>
                                        <span className="sep">·</span>
                                        <span className="strong">{kpis.avgClosureRate}%</span>{' '}
                                        average closure
                                    </>
                                )}
                            </>
                        )
                    }
                />
                <TrendCard
                    label="OVERDUE"
                    card={cards.overdueFindings}
                    icon={TriangleAlert}
                    tone="warn"
                    footer={
                        kpis.overdueFindings === 0 ? (
                            <>Nothing is past its agreed due date</>
                        ) : (
                            <>
                                past the agreed due date in{' '}
                                <span className="strong">{kpis.clientsWithOverdue}</span>{' '}
                                {kpis.clientsWithOverdue === 1 ? 'client' : 'clients'}
                            </>
                        )
                    }
                />
                <TrendCard
                    label="SETUP COMPLETE"
                    card={cards.setupRate}
                    icon={ClipboardCheck}
                    tone="success"
                    percent
                    href="/onboarding"
                    footer={
                        <>
                            <span className="strong">{kpis.setupCompleted}</span> of{' '}
                            <span className="strong">{kpis.organizations}</span> clients have
                            finished building their system
                        </>
                    }
                />
            </div>

            <PortfolioStatusBar segments={statusMix} />

            {/* ── 3. What you might start ────────────────────────────────────────────────── */}
            <PlatformQuickActions isSuperAdmin={isSuperAdmin} onboardingCount={stillOnboarding} />

            {/* ── 4. The portfolio in detail ─────────────────────────────────────────────────
                Full width, and on its own row. It is the densest, most-read thing on the page, so
                the page gives way to it rather than making it shed columns to fit a rail. */}
            <div className="card">
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <Building2 />
                            </span>
                            Organization health
                        </div>
                        <div className="subtitle">
                            Every client in your scope, sorted by overdue work. The sparkline is
                            users over the last eight snapshots; the closing row totals the
                            portfolio.
                        </div>
                    </div>
                    <Link href="/organizations" className="type-tag">
                        Manage
                    </Link>
                </div>
                <PlatformHealthTable rows={health} />
            </div>

            {/* ── 5. The long view, with triage alongside ────────────────────────────────────
                The chart takes the wide column and stands full height, so the rail beside it no
                longer leaves a void underneath the content. */}
            <div className="split-main">
                <div className="stack">
                    <PortfolioTrends trends={trends} historyDays={historyDays} tall />

                    <ManagementSystems rows={byStandard} organizations={kpis.organizations} />
                </div>

                <div className="stack">
                    <PlatformNeedsAttention health={health} isSuperAdmin={isSuperAdmin} />
                    <PlatformActivityFeed items={activity} />
                </div>
            </div>

            {/* ── 6. How the practice is running ─────────────────────────────────────────── */}
            <div className="support-grid">
                <OnboardingSnapshot summary={onboarding} />

                {/* Absent for a consultant — another consultant's workload is not their business,
                    and the grid reflows rather than leaving a hole. */}
                {coverage !== null && <ConsultantLoad coverage={coverage} />}
            </div>

            {/* The provenance line. Every figure above is a rollup, not a live read, and the reader
                is entitled to know how stale it might be. */}
            <div className="kpi-foot" style={{ borderTop: 0, marginTop: 0, paddingTop: 0 }}>
                <span className="live-dot" aria-hidden />
                {refreshedAt === null ? (
                    <>
                        Portfolio metrics refresh hourly · <span className="mono">{today()}</span>
                    </>
                ) : (
                    <>
                        Portfolio metrics last refreshed{' '}
                        <span className="mono">{formatDateTime(refreshedAt)}</span>
                    </>
                )}
                <span className="sep">·</span>
                {historyDays === 0
                    ? 'no daily history recorded yet'
                    : `${historyDays === 1 ? '1 day' : `${historyDays} days`} of daily history behind the trends`}
            </div>
        </PlatformLayout>
    );
}
