import type { CoverageSegment } from '@/types';

/**
 * The portfolio's coverage split as one proportional bar.
 *
 * Covered / At risk / Uncovered are not three facts — they are one distribution of the same
 * portfolio, and three separate counts make the reader do the division. The bar shows the
 * proportion; the legend carries the counts; the head states the denominator out loud, because
 * "3 uncovered" without "of 26" is a number nobody can act on.
 *
 * Deliberately not linked: the two segments worth acting on are the lists directly below it, and a
 * link that scrolls two hundred pixels is friction pretending to be navigation.
 */
export function CoverageBand({
    segments,
    thresholds,
}: {
    segments: CoverageSegment[];
    thresholds: { live: number; onboarding: number };
}) {
    const total = segments.reduce((sum, segment) => sum + segment.count, 0);

    if (total === 0) {
        return null;
    }

    const covered = segments.find((segment) => segment.key === 'covered')?.count ?? 0;

    return (
        <div className="status-bar-card fade-up">
            <div className="status-bar-head">
                <span className="sb-label">Coverage</span>
                <span className="sb-total">
                    {covered} of {total} {total === 1 ? 'client' : 'clients'} covered
                </span>
            </div>

            <div
                className="status-track"
                role="img"
                aria-label={`${covered} of ${total} clients covered`}
            >
                {segments
                    .filter((segment) => segment.count > 0)
                    .map((segment) => (
                        <span
                            className={`cov-seg cov-seg-${segment.key}`}
                            key={segment.key}
                            style={{ width: `${(segment.count / total) * 100}%` }}
                            title={`${segment.label}: ${segment.count}`}
                        />
                    ))}
            </div>

            <div className="status-legend">
                {segments.map((segment) => (
                    <span key={segment.key}>
                        <i className={`cov-dot cov-dot-${segment.key}`} aria-hidden />
                        {segment.label} <span className="n">{segment.count}</span>
                    </span>
                ))}
            </div>

            {/* Rule 15: the thresholds are the one thing here a reader cannot infer from the bar. */}
            <div className="kpi-foot">
                A client is <span className="strong">at risk</span> once nobody assigned to it has
                opened it in {thresholds.onboarding} days while it is still onboarding, or{' '}
                {thresholds.live} days once it is live.
            </div>
        </div>
    );
}
