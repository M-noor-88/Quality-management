import type { CSSProperties } from 'react';

import type { TaskPriority } from '@/types';

/**
 * Task priority chip. Priority is derived from the finding's severity, so it uses the same
 * fixed `:root` status tokens the severity chip does — High must look the same in all 15 themes.
 */
const PRIORITY: Record<TaskPriority, { label: string; color: string }> = {
    high: { label: 'High', color: 'var(--danger)' },
    medium: { label: 'Medium', color: 'var(--warn)' },
    low: { label: 'Low', color: 'var(--neutral)' },
};

export function TaskPriorityBadge({ priority }: { priority: TaskPriority }) {
    const { label, color } = PRIORITY[priority];

    return (
        <span className="tag" style={{ '--tag-color': color } as CSSProperties}>
            {label}
        </span>
    );
}
