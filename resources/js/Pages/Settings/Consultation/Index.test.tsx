import { render, screen } from '@testing-library/react';
import { fireEvent } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import Index from '@/Pages/Settings/Consultation/Index';
import type { ConsultationNote } from '@/types';

const post = vi.fn();
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    router: { get: vi.fn(), post: (...a: unknown[]) => post(...a) },
}));
vi.mock('@/Layouts/AppLayout', () => ({
    AppLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

function note(partial: Partial<ConsultationNote> = {}): ConsultationNote {
    return {
        id: 7,
        title: 'Strengthen root-cause analysis',
        body: 'Use 5 Whys consistently.',
        author: 'Sarah',
        managementSystem: 'ISO 9001',
        status: 'open',
        acknowledgedBy: null,
        acknowledgedAt: null,
        createdAt: '2026-06-08T09:00:00Z',
        ...partial,
    };
}

const baseProps = {
    filters: { status: null, managementSystemId: null },
    standards: [{ id: 1, name: 'ISO 9001' }],
    statuses: [
        { value: 'open', label: 'Open' },
        { value: 'acknowledged', label: 'Acknowledged' },
    ],
};

describe('Settings/Consultation', () => {
    it('shows an empty state with no notes', () => {
        render(<Index notes={[]} {...baseProps} />);
        expect(screen.getByText(/No consultation notes/i)).toBeInTheDocument();
    });

    it('renders a note and acknowledges it', () => {
        post.mockClear();
        render(<Index notes={[note()]} {...baseProps} />);

        expect(screen.getByText('Strengthen root-cause analysis')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /Acknowledge/i }));
        expect(post).toHaveBeenCalledWith('/settings/consultation/7/acknowledge', {}, { preserveScroll: true });
    });

    it('hides the acknowledge button once acknowledged', () => {
        render(<Index notes={[note({ status: 'acknowledged', acknowledgedBy: 'Ahmed' })]} {...baseProps} />);
        expect(screen.queryByRole('button', { name: /Acknowledge/i })).not.toBeInTheDocument();
        expect(screen.getByText(/Acknowledged by Ahmed/i)).toBeInTheDocument();
    });

    it('opens on the five newest recommendations and reveals the rest on request', () => {
        const notes = Array.from({ length: 7 }, (_, index) =>
            note({ id: index, title: `Recommendation ${index}` }),
        );
        render(<Index notes={notes} {...baseProps} />);

        expect(screen.getByText('Recommendation 0')).toBeInTheDocument();
        expect(screen.queryByText('Recommendation 6')).not.toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /Show all 7 recommendations/i }));
        expect(screen.getByText('Recommendation 6')).toBeInTheDocument();
        expect(screen.getByRole('region', { name: 'All recommendations' })).toHaveClass(
            'reveal-scroll',
        );

        fireEvent.click(screen.getByRole('button', { name: /Show fewer/i }));
        expect(screen.queryByText('Recommendation 6')).not.toBeInTheDocument();
    });

    it('leaves a short list as a plain list, with no reveal control', () => {
        render(<Index notes={[note()]} {...baseProps} />);
        expect(screen.queryByRole('button', { name: /Show all/i })).not.toBeInTheDocument();
    });
});
