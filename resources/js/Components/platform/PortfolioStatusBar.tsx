import { Link } from '@inertiajs/react';

import type { PlatformStatusSegment } from '@/types';

/**
 * The portfolio's account-state mix as one proportional bar.
 *
 * Active / Suspended / Archived were three KPI tiles. They are not three facts — they are one
 * distribution, and three separate numbers structurally cannot show proportion: "20 · 3 · 1" makes
 * the reader do the division. One bar shows it, in a third of the space, and freed two slots in the
 * KPI band for figures that actually move.
 *
 * Every segment is a link into the filtered list, so the bar is also navigation.
 */
export function PortfolioStatusBar({ segments }: { segments: PlatformStatusSegment[] }) {
    const total = segments.reduce((sum, segment) => sum + segment.count, 0);

    if (total === 0) {
        return null;
    }

    return (
        <div className="status-bar-card">
            <div className="status-bar-head">
                <span className="sb-label">Account state</span>
                <span className="sb-total">
                    {total} {total === 1 ? 'organization' : 'organizations'}
                </span>
            </div>

            <div
                className="status-track"
                role="img"
                aria-label={segments
                    .map((segment) => `${segment.count} ${segment.label.toLowerCase()}`)
                    .join(', ')}
            >
                {segments.map((segment) => (
                    <Link
                        key={segment.key}
                        href="/organizations"
                        className={`status-seg-${segment.key}`}
                        style={{ width: `${segment.percent}%` }}
                        tabIndex={-1}
                        aria-hidden
                    />
                ))}
            </div>

            {/* The legend carries the accessible, keyboard-reachable copy of the same links —
                the track itself is a picture. */}
            <div className="status-legend">
                {segments.map((segment) => (
                    <Link key={segment.key} href="/organizations">
                        <span className={`swatch status-seg-${segment.key}`} aria-hidden />
                        <span className="n">{segment.count}</span>
                        <span>{segment.label}</span>
                        <span className="pct">{Math.round(segment.percent)}%</span>
                    </Link>
                ))}
            </div>
        </div>
    );
}
