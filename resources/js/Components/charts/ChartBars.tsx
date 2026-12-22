import type { CSSProperties } from 'react';

import type { ChartData } from '@/types';

/** The two series slots the CSS chart supports — `i` then `i.alt` (qms-extras.css `.chart-bars`). */
const SERIES_FILL = ['var(--primary)', 'var(--accent)'];

interface ChartBarsProps {
    /** A `line` or `bar` ChartData payload. Anything else renders nothing. */
    data: ChartData;
    /** How many trailing categories to draw — the CSS chart stays legible up to about a dozen. */
    points?: number;
    /** Turns a raw category key into the short mono label under each bar. */
    formatLabel?: (category: string) => string;
    /** What the chart says, for anyone who can't see it. */
    ariaLabel: string;
}

/**
 * The mockups' pure-CSS column chart (`.chart-bars` + `.legend`).
 *
 * Costs zero KB, themes automatically with the palette, and is the right tool for a one- or
 * two-series distribution. ApexCharts stays for the widget engine, where the chart type is
 * user-chosen; it should never be loaded just to draw six bars.
 *
 * Bar heights are a share of the largest value across both series, so the two series stay
 * comparable. The flex column normalises anything that would overflow.
 */
export function ChartBars({
    data,
    points = 8,
    formatLabel = (category) => category,
    ariaLabel,
}: ChartBarsProps) {
    if (data.type !== 'line' && data.type !== 'bar') {
        return null;
    }

    const start = Math.max(0, data.categories.length - points);
    const categories = data.categories.slice(start);

    if (categories.length === 0) {
        return null;
    }

    const series = data.series.slice(0, SERIES_FILL.length).map((one) => ({
        name: one.name,
        data: one.data.slice(start).map((value) => value ?? 0),
    }));
    const max = Math.max(1, ...series.flatMap((one) => one.data));

    return (
        <>
            <div className="chart-bars" role="img" aria-label={ariaLabel}>
                {categories.map((category, index) => (
                    <div className="cb" key={`${category}-${index}`}>
                        <div className="stackwrap">
                            {series.map((one, slot) => (
                                <i
                                    key={one.name}
                                    className={slot === 1 ? 'alt' : undefined}
                                    style={{
                                        height: `${Math.round(((one.data[index] ?? 0) / max) * 100)}%`,
                                    }}
                                />
                            ))}
                        </div>
                        <b>{formatLabel(category)}</b>
                    </div>
                ))}
            </div>

            <div className="legend">
                {series.map((one, slot) => (
                    <span key={one.name}>
                        <i style={{ background: SERIES_FILL[slot] } as CSSProperties} /> {one.name}
                    </span>
                ))}
            </div>
        </>
    );
}
