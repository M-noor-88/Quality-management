import { Link } from '@inertiajs/react';
import { Minus, TrendingDown, TrendingUp, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

import { CountUp } from '@/Components/ui/CountUp';
import type { PlatformTrendCard, TrendPolarity } from '@/types';

interface TrendCardProps {
    /** Uppercase mono data label — `OPEN FINDINGS`, `SETUP COMPLETE`. */
    label: string;
    card: PlatformTrendCard;
    icon: LucideIcon;
    tone?: 'primary' | 'success' | 'warn' | 'info';
    percent?: boolean;
    /**
     * The supporting line: the denominator, the worst case, the share. This is what turns
     * "247" into a sentence someone can act on, so it is required, not decoration.
     */
    footer: ReactNode;
    /** Where drilling into this figure leads. A figure you can't drill into stays a plain card. */
    href?: string;
}

/** Width and height of the inline sparkline, in user units. */
const SPARK_W = 88;
const SPARK_H = 26;

/**
 * One tile of the portfolio band: the live figure, the measured trend behind it, the change over
 * the span actually measured, and a supporting line.
 *
 * ## Two rules this component exists to enforce
 *
 * **1. Colour follows meaning, not sign.** Open findings rising is bad; setup completion rising is
 * good. The server sends `polarity` with every card and the chip resolves `good` / `bad` from
 * polarity × direction. A green "↑ 12%" on a rising overdue count is the classic dashboard lie and
 * it is not reachable from here.
 *
 * **2. A trend that cannot be measured is not drawn.** `series` arrives empty whenever there are
 * fewer than two daily snapshots, and the card then says so instead of rendering a flat line
 * through a single point. Where there *is* history, the card states the real span — "over 6 days",
 * not "vs 30 days" — because the rollup may have been running for less than the window we asked
 * for. A sparkline on this page always means real measured movement.
 */
export function TrendCard({
    label,
    card,
    icon: Icon,
    tone = 'primary',
    percent = false,
    footer,
    href,
}: TrendCardProps) {
    const { value, series, deltaAbs, deltaPct, spanDays, polarity } = card;
    const measured = series.length >= 2;

    const body = (
        <>
            <div className="kpi-hdr">
                <span className="kpi-label">{label}</span>
                <span className={`kpi-icon ${tone}`} aria-hidden>
                    <Icon />
                </span>
            </div>

            <div className="kpi-figure">
                <div className="kpi-val">
                    {value === null ? '—' : <CountUp value={value} format={percent ? 'percent' : 'number'} />}
                </div>
                {measured && <MiniSparkline data={series} polarity={polarity} />}
            </div>

            <div className="kpi-sub">
                {measured && deltaAbs !== null ? (
                    <>
                        <DeltaChip
                            deltaAbs={deltaAbs}
                            deltaPct={deltaPct}
                            polarity={polarity}
                            percent={percent}
                        />
                        <span>over {spanDays === 1 ? '1 day' : `${spanDays} days`}</span>
                    </>
                ) : (
                    // Said plainly rather than hidden: the reader should know the figure is real
                    // and only the *direction* is unavailable.
                    <span>No trend yet — needs two daily snapshots</span>
                )}
            </div>

            <div className="kpi-foot">{footer}</div>
        </>
    );

    if (href === undefined) {
        return <div className="kpi">{body}</div>;
    }

    return (
        <Link className="kpi" href={href}>
            {body}
        </Link>
    );
}

/**
 * The change chip. `direction` is the sign; `good` / `bad` is the sign read through the metric's
 * polarity — they are not the same thing and the class names keep them apart.
 */
function DeltaChip({
    deltaAbs,
    deltaPct,
    polarity,
    percent,
}: {
    deltaAbs: number;
    deltaPct: number | null;
    polarity: TrendPolarity;
    percent: boolean;
}) {
    if (deltaAbs === 0) {
        return (
            <span className="kpi-trend flat">
                <Minus aria-hidden /> no change
            </span>
        );
    }

    const rising = deltaAbs > 0;
    const good = polarity === 'higher-is-better' ? rising : !rising;
    const Arrow = rising ? TrendingUp : TrendingDown;

    // A percentage-point metric moving is reported in points, not as a percentage of a percentage:
    // 71% → 75% is "+4 pts", never "+5.6%".
    const magnitude = percent
        ? `${Math.abs(deltaAbs)} pts`
        : deltaPct !== null
          ? `${Math.abs(deltaPct)}%`
          : String(Math.abs(deltaAbs));

    return (
        <span className={`kpi-trend ${good ? 'good' : 'bad'}`}>
            <Arrow aria-hidden />
            {rising ? '+' : '−'}
            {magnitude}
        </span>
    );
}

/**
 * The inline trend. Drawn from the same numbers as the delta, coloured by the same judgement, so
 * the shape and the chip can never disagree. Decorative — `aria-hidden`; the figure and the chip
 * carry the meaning for anyone who can't see it.
 */
function MiniSparkline({ data, polarity }: { data: number[]; polarity: TrendPolarity }) {
    const max = Math.max(...data);
    const min = Math.min(...data);
    const range = max - min || 1;

    // Inset by the stroke width so the line is never clipped at the extremes.
    const pad = 1.5;
    const points = data.map((value, index) => {
        const x = (index / (data.length - 1)) * SPARK_W;
        const y = SPARK_H - pad - ((value - min) / range) * (SPARK_H - pad * 2);

        return `${x.toFixed(1)},${y.toFixed(1)}`;
    });

    const rising = data[data.length - 1] - data[0] > 0;
    const flat = data[data.length - 1] === data[0];
    const good = polarity === 'higher-is-better' ? rising : !rising;
    const stroke = flat ? 'var(--muted)' : good ? 'var(--ok)' : 'var(--danger)';

    return (
        <svg
            className="kpi-spark"
            viewBox={`0 0 ${SPARK_W} ${SPARK_H}`}
            preserveAspectRatio="none"
            aria-hidden
        >
            <polyline
                points={points.join(' ')}
                fill="none"
                stroke={stroke}
                strokeWidth={1.75}
                strokeLinejoin="round"
                strokeLinecap="round"
                vectorEffect="non-scaling-stroke"
            />
        </svg>
    );
}
