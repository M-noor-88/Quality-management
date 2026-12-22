import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

interface EmptyPanelProps {
    icon: LucideIcon;
    title: string;
    description: string;
    /** A `.btn-add` that gets the user out of the empty state. */
    action?: ReactNode;
    /** Drop the dashed card frame when the panel already sits inside one (a card, a table shell). */
    inset?: boolean;
}

/**
 * The design system's empty state (`.empty-state[.dashed]`). Empty states here **instruct**
 * rather than apologise — they name the next action, because an empty list is usually a
 * filter that is too narrow or a step not taken yet.
 *
 * Replaces `Components/app-shell/EmptyState` on converted pages; that one goes when the last
 * page using it is ported.
 */
export function EmptyPanel({ icon: Icon, title, description, action, inset = false }: EmptyPanelProps) {
    return (
        <div className={`empty-state${inset ? '' : ' dashed'}`}>
            <div className="empty-state-ic" aria-hidden>
                <Icon />
            </div>
            <h3>{title}</h3>
            <p>{description}</p>
            {action}
        </div>
    );
}
