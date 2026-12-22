export interface DistributionRow {
    label: string;
    /** The mono figure on the right — a count, a share, or both. */
    meta: string;
    /** Bar fill, 0–100. */
    percent: number;
    /** Bar colour. Omit for the neutral primary fill. */
    tone?: 'ok' | 'warn' | 'danger';
}

/**
 * A stack of labelled progress bars (`.bar` from qms-extras.css) — the mockups' answer to a
 * small categorical breakdown. Zero KB, themes with the palette, and readable at a glance in a
 * way a four-slice pie chart is not.
 */
export function DistributionBars({ rows }: { rows: DistributionRow[] }) {
    return (
        <>
            {rows.map((row, index) => (
                <div key={row.label} style={{ marginBottom: index === rows.length - 1 ? 0 : 14 }}>
                    <div className="mb-1.5 flex items-center justify-between gap-3">
                        <span style={{ fontSize: 12.5, fontWeight: 600, color: 'var(--ink)' }}>
                            {row.label}
                        </span>
                        <span
                            className="mono"
                            style={{ fontSize: 11.5, fontWeight: 700, color: 'var(--ink-soft)' }}
                        >
                            {row.meta}
                        </span>
                    </div>
                    <div className={`bar${row.tone === undefined ? '' : ` ${row.tone}`}`}>
                        <span style={{ width: `${Math.max(0, Math.min(100, row.percent))}%` }} />
                    </div>
                </div>
            ))}
        </>
    );
}
