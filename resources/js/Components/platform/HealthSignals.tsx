import type { HealthSignal, HealthState } from '@/types';

/**
 * The four verdicts across the top of System health: is the data fresh, are background jobs
 * running, what is storage costing, are the seats real.
 *
 * Each tile is a **conclusion**, not a measurement — three of the four are states rather than
 * quantities, which is why this is not the `.kpi` band the dashboard uses. Every tile carries its
 * state as a word as well as a colour (§28: a critical state is never communicated by colour
 * alone), and every one carries a supporting line, because "Not running" without "every figure in
 * the Console is frozen at its last run" is an alarm nobody knows how to act on.
 *
 * The verdicts are computed server-side from the same values the panels below render, so the band
 * and the detail cannot disagree.
 */

/** The word shown beside each state. `Idle` reads as "unmeasured", which is what it means. */
const STATE_LABEL: Record<HealthState, string> = {
    ok: 'Healthy',
    warn: 'Attention',
    down: 'Action needed',
    info: 'For info',
    idle: 'Not measured',
};

export function HealthSignals({ signals }: { signals: HealthSignal[] }) {
    return (
        <div className="health-band fade-up">
            {signals.map((signal) => (
                <div className={`health-signal is-${signal.state}`} key={signal.key}>
                    <div className="hs-head">
                        <span className="hs-label">{signal.label}</span>
                        <span className="hs-state">{STATE_LABEL[signal.state]}</span>
                    </div>
                    <div className="hs-figure">{signal.headline}</div>
                    <div className="hs-detail">{signal.detail}</div>
                </div>
            ))}
        </div>
    );
}
