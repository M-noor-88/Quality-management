export interface DonutSlice {
    label: string;
    value: number;
    /** What the slice means, in a few words. Rendered under the label in the legend. */
    hint?: string;
}

interface DonutChartProps {
    slices: DonutSlice[];
    /** Centre figure. The total is the usual choice; pass a share when that reads better. */
    centreValue: string;
    centreLabel: string;
    ariaLabel: string;
    /** Explicit colours, one per slice. Omit to use the theme sequence below. */
    colours?: string[];
    size?: number;
}

/**
 * The categorical palette, in the order slices are drawn.
 *
 * Every entry is a **theme token**, so the chart re-colours with the palette switcher like the rest
 * of the page — no hard-coded hexes, and a rebrand reaches it for free. The order runs brand →
 * accent → the two neutral-ish status hues → tints, which keeps the two largest slices in the
 * brand's own colours and lets the tail recede.
 *
 * Six is the ceiling on purpose: past that a reader cannot tell slices apart anyway, so the caller
 * groups the tail into "Other" rather than the palette growing.
 */
const THEME_SEQUENCE = [
    'var(--primary)',
    'var(--accent)',
    'var(--info)',
    'var(--ok)',
    'var(--primary-soft)',
    'var(--neutral)',
];

const STROKE = 18;

/**
 * A donut, drawn as one SVG circle per slice using `stroke-dasharray` — no chart library, no
 * path maths, and it themes from tokens.
 *
 * A donut rather than a pie: the hole carries the total, so the chart answers "how is it split"
 * *and* "how much is there" in one object. A pie has to put the total somewhere else.
 *
 * Slices below a whole percent still get a visible sliver, because "almost none" and "none" are
 * different answers and a client that exists should never render as absent.
 */
export function DonutChart({
    slices,
    centreValue,
    centreLabel,
    ariaLabel,
    colours = THEME_SEQUENCE,
    size = 148,
}: DonutChartProps) {
    const total = slices.reduce((sum, slice) => sum + slice.value, 0);

    if (total === 0) {
        return null;
    }

    const radius = (size - STROKE) / 2;
    const circumference = 2 * Math.PI * radius;

    // Each slice is one circle dashed to its own arc length and rotated past everything before it.
    // The running offset is resolved up front rather than accumulated inside the render callback,
    // which would mutate across renders.
    const arcs = slices.reduce<{ slice: DonutSlice; length: number; offset: number }[]>(
        (drawn, slice) => {
            const previous = drawn[drawn.length - 1];
            const offset = previous === undefined ? 0 : previous.offset + previous.length;

            return [...drawn, { slice, length: (slice.value / total) * circumference, offset }];
        },
        [],
    );

    return (
        <div className="donut">
            <svg
                width={size}
                height={size}
                viewBox={`0 0 ${size} ${size}`}
                role="img"
                aria-label={ariaLabel}
            >
                <g transform={`rotate(-90 ${size / 2} ${size / 2})`}>
                    <circle
                        cx={size / 2}
                        cy={size / 2}
                        r={radius}
                        fill="none"
                        stroke="var(--bg-2)"
                        strokeWidth={STROKE}
                    />
                    {arcs.map(({ slice, length, offset }, index) => (
                        <circle
                            key={slice.label}
                            cx={size / 2}
                            cy={size / 2}
                            r={radius}
                            fill="none"
                            stroke={colours[index % colours.length]}
                            strokeWidth={STROKE}
                            strokeDasharray={`${length} ${circumference - length}`}
                            strokeDashoffset={-offset}
                        />
                    ))}
                </g>

                <text
                    x="50%"
                    y="50%"
                    className="donut-value"
                    textAnchor="middle"
                    dominantBaseline="middle"
                    dy="-4"
                >
                    {centreValue}
                </text>
                <text
                    x="50%"
                    y="50%"
                    className="donut-label"
                    textAnchor="middle"
                    dominantBaseline="middle"
                    dy="14"
                >
                    {centreLabel}
                </text>
            </svg>

            <div className="donut-legend">
                {slices.map((slice, index) => (
                    <div className="dl-row" key={slice.label}>
                        <span
                            className="dl-swatch"
                            style={{ background: colours[index % colours.length] }}
                            aria-hidden
                        />
                        <span className="dl-body">
                            <span className="dl-label">{slice.label}</span>
                            {slice.hint !== undefined && (
                                <span className="dl-hint">{slice.hint}</span>
                            )}
                        </span>
                        <span className="dl-value">
                            <span className="n">{slice.value}</span>
                            <span className="p">{Math.round((slice.value / total) * 100)}%</span>
                        </span>
                    </div>
                ))}
            </div>
        </div>
    );
}
