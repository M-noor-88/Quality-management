interface SparklineProps {
    data: number[];
    className?: string;
}

const WIDTH = 80;
const HEIGHT = 24;

/**
 * A tiny inline-SVG trend line (no chart library) for dense places like table rows. Draws a
 * normalized polyline in the brand chart colour; renders an em dash when there are fewer than two
 * points. Decorative — `aria-hidden` (the row's numbers carry the meaning).
 */
export function Sparkline({ data, className }: SparklineProps) {
    if (data.length < 2) {
        return <span className="text-xs text-muted-foreground">—</span>;
    }

    const max = Math.max(...data);
    const min = Math.min(...data);
    const range = max - min || 1;

    const points = data
        .map((value, index) => {
            const x = (index / (data.length - 1)) * WIDTH;
            const y = HEIGHT - ((value - min) / range) * HEIGHT;

            return `${x.toFixed(1)},${y.toFixed(1)}`;
        })
        .join(' ');

    return (
        <svg
            width={WIDTH}
            height={HEIGHT}
            viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
            className={className}
            preserveAspectRatio="none"
            aria-hidden
        >
            <polyline
                points={points}
                fill="none"
                style={{ stroke: 'var(--chart-1)' }}
                strokeWidth={1.5}
                strokeLinejoin="round"
                strokeLinecap="round"
            />
        </svg>
    );
}
