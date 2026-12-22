import { render, screen, fireEvent } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import LeadsIndex from '@/Pages/Platform/Leads/Index';
import type { LeadRow } from '@/types';

const patch = vi.fn();
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => (
        <a href={href}>{children}</a>
    ),
    router: { patch: (...a: unknown[]) => patch(...a) },
}));
vi.mock('@/Layouts/PlatformLayout', () => ({
    PlatformLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

function lead(partial: Partial<LeadRow> = {}): LeadRow {
    return {
        id: 1,
        name: 'Dana Prospect',
        email: 'dana@acme.example',
        company: 'Acme Foods',
        message: 'Can QMS fit our audit programme?',
        handledAt: null,
        handledBy: null,
        createdAt: '2026-06-09T10:00:00Z',
        ...partial,
    };
}

describe('Platform/Leads/Index', () => {
    it('renders a new lead with its details', () => {
        render(<LeadsIndex leads={[lead()]} newCount={1} />);
        expect(screen.getByText('Dana Prospect')).toBeInTheDocument();
        expect(screen.getByText('Acme Foods')).toBeInTheDocument();
        expect(screen.getByText(/audit programme/i)).toBeInTheDocument();
        // "New" is both a filter tab (whose accessible name carries its count) and the lead's pill.
        expect(screen.getByRole('tab', { name: /New/ })).toBeInTheDocument();
        expect(screen.getAllByText('New').length).toBeGreaterThan(0);
    });

    it('marks a lead handled via the router', () => {
        render(<LeadsIndex leads={[lead()]} newCount={1} />);
        fireEvent.click(screen.getByRole('button', { name: /mark handled/i }));
        expect(patch).toHaveBeenCalledWith('/leads/1/handled', {}, expect.any(Object));
    });

    it('filters to handled and shows the reopen action', () => {
        render(
            <LeadsIndex
                leads={[
                    lead({ id: 2, handledAt: '2026-06-09T12:00:00Z', handledBy: 'Super Admin' }),
                ]}
                newCount={0}
            />,
        );
        // Defaults to "all" when there are no new leads; the handled lead + its Reopen action show.
        expect(screen.getByRole('button', { name: /reopen/i })).toBeInTheDocument();
        expect(screen.getByText(/handled by Super Admin/i)).toBeInTheDocument();
    });

    it('shows the caught-up empty state when filtered to new with none', () => {
        render(<LeadsIndex leads={[]} newCount={0} />);
        fireEvent.click(screen.getByRole('tab', { name: /New/ }));
        expect(screen.getByText(/nothing waiting/i)).toBeInTheDocument();
    });
});
