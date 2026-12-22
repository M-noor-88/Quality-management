import { fireEvent, render, screen, within } from '@testing-library/react';
import type { ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import Index from '@/Pages/Findings/Index';
import type { FindingRow } from '@/types';

const auth = vi.hoisted(() => ({
    user: { isAdmin: false, permissions: ['add'] } as { isAdmin: boolean; permissions: string[] },
}));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => <a href={href}>{children}</a>,
    router: { reload: vi.fn(), visit: vi.fn() },
    usePage: () => ({ props: { auth: { user: auth.user } } }),
}));
vi.mock('@/Layouts/AppLayout', () => ({
    AppLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

afterEach(() => {
    auth.user = { isAdmin: false, permissions: ['add'] };
});

function finding(partial: Partial<FindingRow> = {}): FindingRow {
    return {
        id: 118,
        title: 'Concrete cube strength below the mix design',
        severity: 'major',
        status: 'in_progress',
        managementSystem: 'ISO 9001:2015',
        department: 'Quality',
        owner: 'Hind',
        dueDate: '2026-07-28',
        isOverdue: true,
        ...partial,
    };
}

const minor = finding({
    id: 121,
    title: 'Calibration overdue in the laboratory',
    severity: 'minor',
    status: 'open',
    owner: 'Omar',
    dueDate: '2026-08-20',
    isOverdue: false,
});

const kpis = { total: 2, open: 2, overdue: 1, closed: 0 };

function table() {
    return screen.getByRole('table');
}

describe('Findings/Index', () => {
    it('lists every finding in scope with its ID and owner', () => {
        render(<Index findings={[finding(), minor]} kpis={kpis} />);

        expect(within(table()).getAllByRole('row')).toHaveLength(3); // header + 2
        expect(screen.getByText('#118')).toBeInTheDocument();
        expect(screen.getByText('Omar')).toBeInTheDocument();
    });

    it('narrows the table with the severity chips and reports the filtered count', () => {
        render(<Index findings={[finding(), minor]} kpis={kpis} />);

        fireEvent.click(screen.getByRole('button', { name: /^Filter/ }));
        fireEvent.click(screen.getByRole('button', { name: 'Minor' }));

        expect(within(table()).getAllByRole('row')).toHaveLength(2); // header + 1
        expect(screen.getByText('#121')).toBeInTheDocument();
        expect(screen.queryByText('#118')).not.toBeInTheDocument();
    });

    it('searches across title, owner and department', () => {
        render(<Index findings={[finding(), minor]} kpis={kpis} />);

        fireEvent.change(screen.getByRole('searchbox', { name: /Search by title/i }), {
            target: { value: 'omar' },
        });

        expect(within(table()).getAllByRole('row')).toHaveLength(2);
        expect(screen.getByText('#121')).toBeInTheDocument();
    });

    it('offers a way out when a filter matches nothing', () => {
        render(<Index findings={[finding()]} kpis={kpis} />);

        fireEvent.click(screen.getByRole('button', { name: /^Filter/ }));
        fireEvent.click(screen.getByRole('button', { name: 'Closed' }));

        // The way out is offered inside the empty state itself, not only in the filter panel.
        const empty = screen.getByText(/No finding matches this filter/i).closest('.empty-state');
        fireEvent.click(within(empty as HTMLElement).getByRole('button', { name: 'Clear filters' }));

        expect(screen.getByText('#118')).toBeInTheDocument();
    });

    it('shows the empty state, not a table, when nothing has been raised', () => {
        render(<Index findings={[]} kpis={{ total: 0, open: 0, overdue: 0, closed: 0 }} />);

        expect(screen.getByText(/No findings raised yet/i)).toBeInTheDocument();
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
    });

    it('hides Raise finding from a user who cannot add in any department', () => {
        auth.user = { isAdmin: false, permissions: ['view'] };
        render(<Index findings={[finding()]} kpis={kpis} />);

        expect(screen.queryByRole('link', { name: /Raise finding/i })).not.toBeInTheDocument();
    });
});
