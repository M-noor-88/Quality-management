import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { CommentThread } from '@/Components/findings/CommentThread';
import type { FindingComment } from '@/types';

function comment(partial: Partial<FindingComment> = {}): FindingComment {
    return {
        id: 1,
        authorName: 'Dana',
        authorKind: 'org_user',
        body: 'Looks good',
        createdAt: '2026-06-08T10:00:00Z',
        ...partial,
    };
}

describe('CommentThread', () => {
    it('shows an empty state when there are no comments', () => {
        render(<CommentThread comments={[]} />);
        expect(screen.getByText(/No comments yet/i)).toBeInTheDocument();
    });

    it('badges consultant and internal authors distinctly', () => {
        render(
            <CommentThread
                comments={[
                    comment({ id: 1, authorName: 'Dana', authorKind: 'org_user', body: 'Our reply' }),
                    comment({ id: 2, authorName: 'Sarah', authorKind: 'consultant', body: 'Deepen the 5 Whys' }),
                ]}
            />,
        );

        expect(screen.getByText('Dana')).toBeInTheDocument();
        expect(screen.getByText('Sarah')).toBeInTheDocument();
        expect(screen.getByText('Internal')).toBeInTheDocument();
        expect(screen.getByText('Consultant')).toBeInTheDocument();
        expect(screen.getByText('Deepen the 5 Whys')).toBeInTheDocument();
    });
});
