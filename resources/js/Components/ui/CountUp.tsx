import { useCountUp } from '@/hooks/useCountUp';

interface CountUpProps {
    value: number;
    /** `percent` appends `%`. Decimals follow the target (integer → none, else one). */
    format?: 'number' | 'percent';
    className?: string;
}

/**
 * A KPI number that counts up to its value on first paint and gently tweens when a live refresh changes
 * it (Sprint 19). Pairs with `tabular-nums` at the call site so digits don't jitter. Under reduced
 * motion it renders the final value immediately (no animation). Null/`—` cases are handled by the
 * caller; this only renders a real number.
 */
export function CountUp({ value, format = 'number', className }: CountUpProps) {
    const display = useCountUp(value);
    const decimals = Number.isInteger(value) ? 0 : 1;
    const text = display.toFixed(decimals);

    return <span className={className}>{format === 'percent' ? `${text}%` : text}</span>;
}
