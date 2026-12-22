import type { FindingStatus } from '@/types';

/**
 * The closed-loop status pills. The colours read as a progression rather than a palette:
 * grey = raised and untouched, amber = being worked, cyan = waiting on the verifier,
 * green = verified and closed, red = it came back.
 */
const STATUS: Record<FindingStatus, { label: string; pill: string }> = {
    open: { label: 'Open', pill: 'st-inactive' },
    in_progress: { label: 'In Progress', pill: 'st-pending' },
    pending_verification: { label: 'Pending Verification', pill: 'st-info' },
    closed: { label: 'Closed', pill: 'st-active' },
    reopened: { label: 'Reopened', pill: 'st-rejected' },
};

/** Finding status pill. */
export function FindingStatusBadge({ status }: { status: FindingStatus }) {
    const { label, pill } = STATUS[status];

    return (
        <span className={`status-pill ${pill}`}>
            <span className="dot" aria-hidden />
            {label}
        </span>
    );
}
