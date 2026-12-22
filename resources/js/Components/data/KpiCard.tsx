import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

import { CountUp } from '@/Components/ui/CountUp';

interface KpiCardProps {
    /** Uppercase mono data label — `OPEN FINDINGS`, `CLOSURE RATE`. */
    label: string;
    /** `null` renders an em dash: the figure genuinely isn't available yet, which is not zero. */
    value: number | null;
    /** The sentence-case explanation under the figure. */
    sub: string;
    icon: LucideIcon;
    tone?: 'primary' | 'success' | 'warn' | 'info';
    /** `highlight` = the headline figure · `urgent` = needs attention (amber). */
    modifier?: 'highlight' | 'urgent';
    percent?: boolean;
    /** Where drilling into this figure leads. A KPI you can't drill into stays a plain card. */
    href?: string;
}

/**
 * One tile of the `.kpi-grid`. Colour is deliberately rare: a screen carries at most one
 * `highlight` and only as many `urgent` tiles as there are real problems, so amber still
 * means "look at this" by the time the reader reaches the second row.
 */
export function KpiCard({
    label,
    value,
    sub,
    icon: Icon,
    tone = 'primary',
    modifier,
    percent = false,
    href,
}: KpiCardProps) {
    const className = `kpi${modifier ? ` ${modifier}` : ''}`;
    const body = (
        <>
            <div className="kpi-hdr">
                <span className="kpi-label">{label}</span>
                <span className={`kpi-icon ${tone}`} aria-hidden>
                    <Icon />
                </span>
            </div>
            <div className="kpi-val">
                {value === null ? '—' : <CountUp value={value} format={percent ? 'percent' : 'number'} />}
            </div>
            <div className="kpi-sub">{sub}</div>
        </>
    );

    if (href === undefined) {
        return <div className={className}>{body}</div>;
    }

    return (
        <Link className={className} href={href}>
            {body}
        </Link>
    );
}
