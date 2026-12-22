import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import Show from '@/Pages/Findings/Show';
import type { FindingCapabilities, FindingDetail } from '@/types';

// Stub Inertia + the heavy child components so the test focuses on capability-driven button gating.
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children }: { children: React.ReactNode }) => <span>{children}</span>,
    router: { post: vi.fn(), visit: vi.fn() },
    usePage: () => ({ props: { errors: {} } }),
}));
vi.mock('@/Layouts/AppLayout', () => ({
    AppLayout: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));
vi.mock('@/Components/findings/CorrectiveActionDialog', () => ({
    CorrectiveActionDialog: () => <div data-testid="capa-dialog" />,
}));
vi.mock('@/Components/findings/FindingEvidence', () => ({
    FindingEvidence: () => <div data-testid="evidence" />,
}));
vi.mock('@/Components/findings/CommentComposer', () => ({
    CommentComposer: () => <div data-testid="comment-composer" />,
}));

function finding(caps: Partial<FindingCapabilities>, status: FindingDetail['status'] = 'pending_verification'): FindingDetail {
    return {
        id: 1,
        title: 'Major NC',
        severity: 'major',
        status,
        managementSystem: 'ISO 9001',
        department: 'Quality',
        owner: 'Dana',
        dueDate: '2026-07-01',
        isOverdue: false,
        clauseRef: '9.2.1',
        description: 'Non-conformity',
        raisedBy: 'Auditor',
        closedBy: null,
        closedAt: null,
        createdAt: '2026-06-01T00:00:00Z',
        correctiveActions: [
            {
                id: 5,
                rootCause: 'cause',
                actionPlan: 'plan',
                owner: 'Dana',
                status: 'open',
                targetDate: null,
                implementedAt: null,
                verifiedBy: null,
                verifiedAt: null,
                evidence: [],
            },
        ],
        evidence: [],
        comments: [],
        capabilities: {
            addCorrectiveAction: false,
            implement: false,
            approveClose: false,
            reopen: false,
            attachEvidence: false,
            comment: false,
            ...caps,
        },
        timeline: [{ label: 'Raised', at: '2026-06-01T00:00:00Z', by: 'Auditor' }],
    };
}

describe('Findings/Show workflow gating', () => {
    it('shows Approve & Close only when the user may close', () => {
        const { unmount } = render(<Show finding={finding({ approveClose: true })} users={[]} />);
        expect(screen.getByRole('button', { name: /Approve & Close/i })).toBeInTheDocument();
        unmount();

        render(<Show finding={finding({ approveClose: false })} users={[]} />);
        expect(screen.queryByRole('button', { name: /Approve & Close/i })).not.toBeInTheDocument();
    });

    it('shows Reopen only when permitted', () => {
        render(<Show finding={finding({ reopen: true }, 'closed')} users={[]} />);
        expect(screen.getByRole('button', { name: /Reopen/i })).toBeInTheDocument();
    });

    it('shows Mark implemented only when the implement capability is present', () => {
        const { unmount } = render(<Show finding={finding({ implement: true })} users={[]} />);
        expect(screen.getByRole('button', { name: /Mark implemented/i })).toBeInTheDocument();
        unmount();

        render(<Show finding={finding({ implement: false })} users={[]} />);
        expect(screen.queryByRole('button', { name: /Mark implemented/i })).not.toBeInTheDocument();
    });

    it('shows the add-corrective-action dialog only when allowed', () => {
        const { unmount } = render(<Show finding={finding({ addCorrectiveAction: true })} users={[]} />);
        expect(screen.getByTestId('capa-dialog')).toBeInTheDocument();
        unmount();

        render(<Show finding={finding({ addCorrectiveAction: false })} users={[]} />);
        expect(screen.queryByTestId('capa-dialog')).not.toBeInTheDocument();
    });
});
