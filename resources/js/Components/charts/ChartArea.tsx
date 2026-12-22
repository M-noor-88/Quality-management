import { useId } from 'react';

import type { ChartData } from '@/types';

interface ChartAreaProps {
    /** A `line` or `bar` ChartData payload. Anything else renders nothing. */
    data: ChartData;
    /** How many trailing categories to draw. */
    points?: number;
    /** Turns a raw category key into the short mono label under the chart. */
    formatLabel?: (category: string) => string;
    /** What the chart says, for anyone who can't see it. */
    ariaLabel: string;
    /** Plot height in CSS pixels. */
    height?: number;
}

/** The two series slots, in the same order as `.chart-bars` so the two charts stay consistent. */
const SERIES_COLOUR = ['var(--primary)', 'var(--accent)'];

/** Drawing space. Fixed units; the SVG scales to whatever width the card gives it. */
const VB_W = 600;
const VB_H = 200;

/** Room left inside the box so a point on the max or min line is never clipped. */
const PAD_Y = 8;

/**
 * A filled area chart, drawn as inline SVG — no chart library, themed entirely from tokens, so it
 * follows a palette switch with no re-render like everything else on the page.
 *
 * ## Why this replaced the bar chart here
 *
 * The portfolio trends are **cumulative** — "clients we have", "users we have", not "clients added
 * this month". Bars encode a quantity per bucket, so a cumulative series drawn as bars claims each
 * month is a separate amount, and a portfolio that spent eleven months at one client renders as
 * eleven empty slots and a lone column: technically accurate, and it reads as a broken chart.
 *
 * A filled area is the correct form for a running total. It shows the level at every point, so a
 * flat stretch reads as *flat* rather than *missing*, and the fill gives the card weight even when
 * the numbers are small — which is the state a young portfolio is in for most of its first year.
 *
 * The stroke is `vectorEffect="non-scaling-stroke"` so it stays the same visual weight however the
 * card is sized; the fill is allowed to stretch, which is exactly what a fill should do.
 */
export function ChartArea({
    data,
    points = 12,
    formatLabel = (category) => category,
    ariaLabel,
    height = 220,
}: ChartAreaProps) {
    // `useId` keeps the gradient ids unique — two of these on one page would otherwise share a
    // `<defs>` id and the second chart would silently paint with the first one's colours.
    const uid = useId().replace(/:/g, '');

    if (data.type !== 'line' && data.type !== 'bar') {
        return null;
    }

    const start = Math.max(0, data.categories.length - points);
    const categories = data.categories.slice(start);

    if (categories.length === 0) {
        return null;
    }

    const series = data.series.slice(0, SERIES_COLOUR.length).map((one) => ({
        name: one.name,
        data: one.data.slice(start).map((value) => value ?? 0),
    }));

    const values = series.flatMap((one) => one.data);
    const max = Math.max(...values);
    const min = Math.min(...values, 0);
    // A perfectly flat series has no range to scale against. Give it one so the line lands
    // mid-box instead of dividing by zero and vanishing.
    const range = max - min || 1;

    const x = (index: number) =>
        categories.length === 1 ? VB_W / 2 : (index / (categories.length - 1)) * VB_W;
    const y = (value: number) => VB_H - PAD_Y - ((value - min) / range) * (VB_H - PAD_Y * 2);

    return (
        <div className="area-chart">
            <div className="area-plot" style={{ height }}>
                {/* The scale, stated rather than left to be inferred from the shape. */}
                <span className="area-max mono">{formatNumber(max, data.format)}</span>
                <span className="area-min mono">{formatNumber(min, data.format)}</span>

                <svg
                    viewBox={`0 0 ${VB_W} ${VB_H}`}
                    preserveAspectRatio="none"
                    role="img"
                    aria-label={ariaLabel}
                >
                    <defs>
                        {series.map((one, slot) => (
                            <linearGradient
                                key={one.name}
                                id={`area-${uid}-${slot}`}
                                x1="0"
                                y1="0"
                                x2="0"
                                y2="1"
                            >
                                <stop
                                    offset="0%"
                                    stopColor={SERIES_COLOUR[slot]}
                                    stopOpacity="0.30"
                                />
                                <stop
                                    offset="100%"
                                    stopColor={SERIES_COLOUR[slot]}
                                    stopOpacity="0.02"
                                />
                            </linearGradient>
                        ))}
                    </defs>

                    {/* Four gridlines. Enough to read a level against, few enough to stay quiet. */}
                    {[0, 0.25, 0.5, 0.75, 1].map((fraction) => (
                        <line
                            key={fraction}
                            x1="0"
                            x2={VB_W}
                            y1={PAD_Y + fraction * (VB_H - PAD_Y * 2)}
                            y2={PAD_Y + fraction * (VB_H - PAD_Y * 2)}
                            stroke="var(--line-soft)"
                            strokeWidth="1"
                            vectorEffect="non-scaling-stroke"
                        />
                    ))}

                    {series.map((one, slot) => {
                        const line = one.data
                            .map((value, index) => `${x(index)},${y(value)}`)
                            .join(' L ');

                        return (
                            <g key={one.name}>
                                <path
                                    d={`M ${x(0)},${VB_H} L ${line} L ${x(one.data.length - 1)},${VB_H} Z`}
                                    fill={`url(#area-${uid}-${slot})`}
                                />
                                <path
                                    d={`M ${line}`}
                                    fill="none"
                                    stroke={SERIES_COLOUR[slot]}
                                    strokeWidth="2"
                                    strokeLinejoin="round"
                                    strokeLinecap="round"
                                    vectorEffect="non-scaling-stroke"
                                />
                                {/* Only the latest point is marked. Dotting all twelve turns a
                                    trend line into a scatter plot nobody asked for. */}
                                <circle
                                    cx={x(one.data.length - 1)}
                                    cy={y(one.data[one.data.length - 1])}
                                    r="3.5"
                                    fill="var(--card)"
                                    stroke={SERIES_COLOUR[slot]}
                                    strokeWidth="2"
                                    vectorEffect="non-scaling-stroke"
                                />
                            </g>
                        );
                    })}
                </svg>
            </div>

            {/* Labels are HTML, not SVG text: `preserveAspectRatio="none"` stretches the drawing
                space horizontally, which would squash any text inside it. */}
            <div className="area-labels" aria-hidden>
                {categories.map((category, index) => (
                    <span key={`${category}-${index}`}>{formatLabel(category)}</span>
                ))}
            </div>

            {series.length > 1 && (
                <div className="legend">
                    {series.map((one, slot) => (
                        <span key={one.name}>
                            <i style={{ background: SERIES_COLOUR[slot] }} /> {one.name}
                        </span>
                    ))}
                </div>
            )}
        </div>
    );
}

function formatNumber(value: number, format: ChartData['format']): string {
    return format === 'percentage' ? `${Math.round(value)}%` : String(Math.round(value));
}
