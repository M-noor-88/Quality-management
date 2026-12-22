import { Head, router } from '@inertiajs/react';
import { Activity } from 'lucide-react';
import { useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { HealthAdoption } from '@/Components/platform/HealthAdoption';
import { HealthJobs } from '@/Components/platform/HealthJobs';
import { HealthRollup } from '@/Components/platform/HealthRollup';
import { HealthSignals } from '@/Components/platform/HealthSignals';
import { HealthStorage } from '@/Components/platform/HealthStorage';
import { useLivePoll } from '@/hooks/useLivePoll';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDateTime } from '@/lib/dates';
import type { PlatformHealth } from '@/types';

interface HealthIndexProps {
    health: PlatformHealth;
}

/** Refresh just the health payload on a gentle interval — the page is about liveness. */
const LIVE_PROPS = ['health'];

/**
 * System health — is the platform itself working, and what is it costing?
 *
 * Every other page in the Console reports on the clients. This one reports on the machinery that
 * produces those reports, which nothing did before. The failure it exists to catch is specific and
 * quiet: on the production host a single system cron drives `schedule:run`, which drives both the
 * hourly rollup and the short-lived queue worker. If that cron dies nothing errors — the Console
 * simply keeps rendering the figures from whenever it last ran, indefinitely, and looks exactly as
 * confident as it did the day before.
 *
 * Archetype: **governance** (DESIGN.md §6.5) — scope, then data, then traceability. Not executive:
 * an executive page ranks by importance and invites a decision, and three of these four panels are
 * states rather than measurements. The order is instead **what breaks the business fastest**:
 *
 * 1. **Signal band** — four verdicts, each a state word as well as a colour (§28).
 * 2. **Data freshness** — is anything you are reading true? Everything else depends on it.
 * 3. **Background jobs** — why it froze. Paired with freshness because the two figures only
 *    diagnose the cron between them: stale data *with* a rising queue is a dead cron; failures
 *    *with* a fresh rollup are one broken job.
 * 4. **Evidence storage** — what it costs. Reported without a verdict; see the panel.
 * 5. **Seat adoption** — are the licences real? The one commercial fact in the Console.
 *
 * The whole page reads **central tables only** — no tenant schema is entered, so its cost is the
 * same at 20 clients and at 500. The per-client work is done once an hour by the rollup job.
 *
 * Super-admin only, enforced in the controller as well as in the rail (R-4).
 */
export default function HealthIndex({ health }: HealthIndexProps) {
    const { signals, rollup, jobs, storage, adoption, scope, generatedAt } = health;
    const [refreshing, setRefreshing] = useState(false);

    useLivePoll(LIVE_PROPS);

    /**
     * Run the rollup now rather than waiting for the scheduler. Reuses the dashboard's existing
     * endpoint — a second route that recomputes the same rollup would be two places to keep in
     * agreement. It runs synchronously, so the page it returns to already shows the new run.
     */
    const refreshNow = () => {
        setRefreshing(true);
        router.post(
            '/dashboard/refresh-metrics',
            {},
            {
                preserveScroll: true,
                onFinish: () => setRefreshing(false),
            },
        );
    };

    return (
        <PlatformLayout breadcrumbs={[{ label: 'Governance' }, { label: 'System health' }]}>
            <Head title="System health" />

            <div className="page-title-row fade-up">
                <div>
                    <div className="page-title">System health</div>
                    <div className="page-subtitle">
                        Whether the platform itself is working — and what it is costing — across{' '}
                        {scope.clients} {scope.clients === 1 ? 'client' : 'clients'}
                        {scope.live > 0 && <>, {scope.live} live on their system</>}.
                    </div>
                </div>
            </div>

            {scope.clients === 0 ? (
                <EmptyPanel
                    icon={Activity}
                    title="Nothing to measure yet"
                    description="System health reports on the rollup that feeds the rest of the Console, the background jobs behind it, and what the portfolio costs in storage and seats. Onboard an organization and it starts measuring."
                />
            ) : (
                <>
                    <HealthSignals signals={signals} />

                    {/* Freshness and jobs are one diagnosis in two panels — neither figure
                        identifies a dead scheduler on its own, so they are read side by side. */}
                    <div className="split-main">
                        <div className="stack">
                            <HealthRollup
                                rollup={rollup}
                                onRefresh={refreshNow}
                                refreshing={refreshing}
                            />
                            <HealthStorage storage={storage} />
                        </div>
                        <div className="stack">
                            <HealthJobs jobs={jobs} />
                        </div>
                    </div>

                    <HealthAdoption adoption={adoption} />
                </>
            )}

            <div className="kpi-foot" style={{ borderTop: 0, marginTop: 0, paddingTop: 0 }}>
                <span className="live-dot" aria-hidden />
                <span>
                    Read at <span className="mono">{formatDateTime(generatedAt)}</span>
                </span>
                <span className="sep">·</span>
                <span>
                    Client figures come from the rollup, not live from each workspace — which is why
                    the freshness panel comes first.
                </span>
            </div>
        </PlatformLayout>
    );
}
