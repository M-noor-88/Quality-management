import { Link } from '@inertiajs/react';
import { Rocket, TriangleAlert } from 'lucide-react';

import type { OnboardingStage, OnboardingSummary } from '@/types';

/** The four stages in the order a client moves through them, with the colour each carries. */
const STAGES: { key: OnboardingStage; label: string; colour: string }[] = [
    { key: 'provisioning', label: 'Provisioning', colour: 'var(--info)' },
    { key: 'awaiting_admin', label: 'Awaiting admin', colour: 'var(--warn)' },
    { key: 'building', label: 'Building', colour: 'var(--primary)' },
    { key: 'live', label: 'Live', colour: 'var(--ok)' },
];

/**
 * Where the portfolio sits on the onboarding path — the summary of the board, on the home page.
 *
 * The headline is deliberately **not** "how many are onboarding". It is how long the worst one has
 * been waiting, because that is the number that decides whether anyone needs to pick up the phone
 * today. A count of six tells you nothing; "the oldest has been stuck 23 days" tells you what to do.
 */
export function OnboardingSnapshot({ summary }: { summary: OnboardingSummary }) {
    const { stages, stalled, oldestStalledDays, stalledAfterDays } = summary;
    const total = STAGES.reduce((sum, stage) => sum + (stages[stage.key] ?? 0), 0);

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <Rocket />
                        </span>
                        Onboarding
                    </div>
                    <div className="subtitle">Where each client is on the path to a live system.</div>
                </div>
                <Link href="/onboarding" className="type-tag">
                    Open board
                </Link>
            </div>

            <div className="card-body">
                {total === 0 ? (
                    <div className="cell-muted">No clients in scope yet.</div>
                ) : (
                    <>
                        <div className="stage-rows">
                            {STAGES.map((stage) => {
                                const count = stages[stage.key] ?? 0;

                                return (
                                    <Link className="stage-row" href="/onboarding" key={stage.key}>
                                        <span
                                            className="stage-dot"
                                            style={{ background: stage.colour }}
                                            aria-hidden
                                        />
                                        <span className="stage-label">{stage.label}</span>
                                        <span className="stage-track" aria-hidden>
                                            <span
                                                style={{
                                                    width: `${Math.round((count / total) * 100)}%`,
                                                    background: stage.colour,
                                                }}
                                            />
                                        </span>
                                        <span className={`stage-count${count === 0 ? ' zero' : ''}`}>
                                            {count}
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>

                        {stalled > 0 ? (
                            <div className="note warn" style={{ marginTop: 14 }}>
                                <TriangleAlert aria-hidden />
                                <div>
                                    <b>
                                        {stalled} {stalled === 1 ? 'client is' : 'clients are'} past{' '}
                                        {stalledAfterDays} days
                                    </b>{' '}
                                    without going live
                                    {oldestStalledDays !== null && (
                                        <> — the oldest has been waiting {oldestStalledDays} days</>
                                    )}
                                    .
                                </div>
                            </div>
                        ) : (
                            <div className="kpi-foot" style={{ marginTop: 12 }}>
                                Nothing has been onboarding longer than{' '}
                                <span className="strong">{stalledAfterDays} days</span>.
                            </div>
                        )}
                    </>
                )}
            </div>
        </div>
    );
}
