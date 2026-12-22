import type { OrgStatus } from '@/types';

/**
 * The three account states (Anchor §5.2) and how the design system renders each.
 *
 * `dot` is the status colour the filter chips paint their dot with. Status tokens live in
 * `:root` and are identical in every palette — status means the same thing in every theme —
 * which is why a chip may reference one directly.
 */
export const ORG_STATUS: Record<OrgStatus, { label: string; pill: string; dot: string }> = {
    active: { label: 'Active', pill: 'st-active', dot: 'var(--ok)' },
    suspended: { label: 'Suspended', pill: 'st-pending', dot: 'var(--warn)' },
    archived: { label: 'Archived', pill: 'st-info', dot: 'var(--info)' },
};

/** Status pill for a client organization. */
export function OrgStatusBadge({ status }: { status: OrgStatus }) {
    const { label, pill } = ORG_STATUS[status];

    return (
        <span className={`status-pill ${pill}`}>
            <span className="dot" aria-hidden />
            {label}
        </span>
    );
}
