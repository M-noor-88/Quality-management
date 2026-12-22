import { MessageSquare } from 'lucide-react';

import { formatDateTime } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { FindingComment } from '@/types';

/**
 * A finding's discussion thread (org users ↔ assigned consultant), oldest first. Purely
 * presentational — both the tenant finding page and the Console consultation workspace render
 * the same shape, with their own composer beneath. Consultant messages carry the `.c-role`
 * chip so the client↔consultant dialogue reads at a glance.
 */
export function CommentThread({ comments }: { comments: FindingComment[] }) {
    if (comments.length === 0) {
        return (
            <div className="note">
                <MessageSquare aria-hidden />
                <div>No comments yet.</div>
            </div>
        );
    }

    return (
        <div>
            {comments.map((comment) => {
                const isConsultant = comment.authorKind === 'consultant';

                return (
                    <div className="comment" key={comment.id}>
                        <div
                            className="cell-avatar"
                            style={{ background: isConsultant ? 'var(--accent)' : 'var(--primary)' }}
                            aria-hidden
                        >
                            {initials(comment.authorName)}
                        </div>
                        <div className="c-body">
                            <div className="c-head">
                                <span className="c-name">{comment.authorName}</span>
                                <span className="c-role">{isConsultant ? 'Consultant' : 'Internal'}</span>
                                {comment.createdAt !== null && (
                                    <span className="c-time">{formatDateTime(comment.createdAt)}</span>
                                )}
                            </div>
                            <div className="c-text">{comment.body}</div>
                        </div>
                    </div>
                );
            })}
        </div>
    );
}
