import type { CSSProperties } from 'react';

import type { FindingSeverity } from '@/types';

/**
 * Severity is a fixed three-value scale, so it reads the `:root` status tokens rather than the
 * palette — a Major finding must look the same in all 15 themes.
 */
const SEVERITY: Record<FindingSeverity, { label: string; color: string }> = {
    major: { label: 'Major', color: 'var(--danger)' },
    minor: { label: 'Minor', color: 'var(--warn)' },
    info: { label: 'Info', color: 'var(--neutral)' },
};

/** Finding severity chip — the design system's `.tag`, tinted by its leading square. */
export function FindingSeverityBadge({ severity }: { severity: FindingSeverity }) {
    const { label, color } = SEVERITY[severity];

    return (
        <span className="tag" style={{ '--tag-color': color } as CSSProperties}>
            {label}
        </span>
    );
}
