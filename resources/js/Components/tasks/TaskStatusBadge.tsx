import type { TaskStatus } from '@/types';

/**
 * Task status pill. The colours read as a progression, matching the finding pills:
 * grey = queued, amber = being worked, green = done.
 */
const STATUS: Record<TaskStatus, { label: string; pill: string }> = {
    pending: { label: 'Pending', pill: 'st-inactive' },
    in_progress: { label: 'In Progress', pill: 'st-pending' },
    done: { label: 'Done', pill: 'st-active' },
};

export function TaskStatusBadge({ status }: { status: TaskStatus }) {
    const { label, pill } = STATUS[status];

    return (
        <span className={`status-pill ${pill}`}>
            <span className="dot" aria-hidden />
            {label}
        </span>
    );
}
