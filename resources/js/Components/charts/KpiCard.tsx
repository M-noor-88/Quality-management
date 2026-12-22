import { formatChartValue } from '@/lib/chart';
import { cn } from '@/lib/utils';
import type { KpiTile, OutputType } from '@/types';

interface KpiCardProps {
    tiles: KpiTile[];
    format: OutputType;
}

// Semicircle gauge geometry (user units; the SVG scales to its container).
const CX = 100;
const CY = 100;
const R = 80;
const TRACK = 13;
const NEEDLE_R = R - 18;

function clamp(n: number, lo: number, hi: number): number {
    return Math.min(hi, Math.max(lo, n));
}

/** A point on the gauge for a 0–1 fraction (0 = left/min, 1 = right/max). */
function point(fraction: number, radius = R): [number, number] {
    const angle = Math.PI * (1 - clamp(fraction, 0, 1));

    return [CX + radius * Math.cos(angle), CY - radius * Math.sin(angle)];
}

/** The arc path from the gauge start (left) up to the given fraction. */
function arcPath(fraction: number): string {
    const [sx, sy] = point(0);
    const [ex, ey] = point(fraction);

    return `M ${sx} ${sy} A ${R} ${R} 0 0 1 ${ex} ${ey}`;
}

/**
 * The gauge's full-scale maximum. A percentage reads 0–100 naturally; any other figure gets a "nice"
 * round ceiling with a little headroom (50 for 45, 100 for 54, 20 for 13) so the needle always sits in
 * a sensible position without the widget having to configure a target.
 */
function gaugeMax(value: number, format: OutputType): number {
    if (format === 'percentage') {
        return 100;
    }
    if (value <= 0) {
        return 1;
    }
    const mag = 10 ** Math.floor(Math.log10(value));

    return [1, 2, 5, 10].map((m) => m * mag).find((candidate) => candidate > value) ?? 10 * mag;
}

/**
 * A semicircular needle gauge (Design §11.3) — a muted track, a brand-orange value arc, and a navy
 * needle, with the period max marked at the ends. The value itself is overlaid in the gauge's hollow.
 */
function Gauge({
    value,
    format,
    height,
}: {
    value: number | null;
    format: OutputType;
    height: string;
}) {
    const max = value === null ? 1 : gaugeMax(value, format);
    const fraction = value === null ? 0 : clamp(value / max, 0, 1);
    const [nx, ny] = point(fraction, NEEDLE_R);
    const label = formatChartValue(value, format);

    return (
        <div className={cn('w-full', height)}>
            <svg
                viewBox="0 0 200 120"
                preserveAspectRatio="xMidYMid meet"
                className="h-full w-full"
                role="img"
                aria-label={value === null ? 'No value' : `${label} of ${formatChartValue(max, format)}`}
            >
                <path d={arcPath(1)} fill="none" strokeWidth={TRACK} strokeLinecap="round" className="stroke-muted" />
                {value !== null && fraction > 0 && (
                    <path
                        d={arcPath(fraction)}
                        fill="none"
                        strokeWidth={TRACK}
                        strokeLinecap="round"
                        className="stroke-brand"
                    />
                )}
                <line x1={CX} y1={CY} x2={nx} y2={ny} strokeWidth={3} strokeLinecap="round" className="stroke-primary" />
                <circle cx={CX} cy={CY} r={6} className="fill-primary" />
                {/* Min / max bounds at the arc ends. */}
                <text x={CX - R} y={CY + 16} textAnchor="middle" fontSize={9} className="fill-muted-foreground">
                    {formatChartValue(0, format)}
                </text>
                <text x={CX + R} y={CY + 16} textAnchor="middle" fontSize={9} className="fill-muted-foreground">
                    {value === null ? '' : formatChartValue(max, format)}
                </text>
                {/* The headline value in the gauge hollow — SVG text scales with the gauge. */}
                <text
                    x={CX}
                    y={84}
                    textAnchor="middle"
                    fontSize={30}
                    className="fill-foreground font-mono font-semibold tabular-nums"
                >
                    {label}
                </text>
            </svg>
        </div>
    );
}

/**
 * One headline number per source, drawn as a needle gauge (Design §11.3). A single source fills the
 * card; multiple sources lay out a compact row of mini gauges. No chart library — the gauge is plain
 * SVG, so a KPI never pulls ApexCharts.
 */
export function KpiCard({ tiles, format }: KpiCardProps) {
    if (tiles.length === 1) {
        const [tile] = tiles;

        return (
            <div className="flex h-full flex-col items-center justify-center">
                <Gauge value={tile.value} format={format} height="h-28 max-w-[260px]" />
                {tile.period && <p className="mt-1 text-xs text-muted-foreground">{tile.period}</p>}
            </div>
        );
    }

    return (
        <div className={cn('grid gap-4 py-1', tiles.length === 2 ? 'grid-cols-2' : 'grid-cols-2 sm:grid-cols-3')}>
            {tiles.map((tile) => (
                <div key={tile.label} className="flex flex-col items-center">
                    <p className="mb-1 w-full truncate text-center text-xs text-muted-foreground">{tile.label}</p>
                    <Gauge value={tile.value} format={format} height="h-20" />
                    {tile.period && <p className="mt-1 text-xs text-muted-foreground">{tile.period}</p>}
                </div>
            ))}
        </div>
    );
}
