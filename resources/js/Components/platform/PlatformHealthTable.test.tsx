import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import { PlatformHealthTable } from '@/Components/platform/PlatformHealthTable';
import type { PlatformOrgHealth } from '@/types';

vi.mock('@inertiajs/react', () => ({
    // `OrgAvatar` reads the shared `orgLogos` map to resolve a client's logo by slug, so
    // anything rendering an organization needs `usePage` on the mock. Empty map = monograms.
    usePage: () => ({ props: { orgLogos: {} } }),
    Link: ({
        children,
        href,
        className,
        dir,
    }: {
        children: ReactNode;
        href: string;
        className?: string;
        dir?: string;
    }) => (
        <a href={href} className={className} dir={dir}>
            {children}
        </a>
    ),
}));

function org(partial: Partial<PlatformOrgHealth> = {}): PlatformOrgHealth {
    return {
        id: 't1',
        name: 'Acme Ltd',
        slug: 'acme',
        status: 'active',
        users: 5,
        openFindings: 0,
        overdueFindings: 0,
        closureRate: 0,
        setupCompleted: true,
        standards: ['ISO 9001'],
        consultants: ['S. Nour'],
        lastActivity: null,
        onboardedAt: '2026-01-04T09:00:00+00:00',
        sparkline: [],
        ...partial,
    };
}

/** The totals row is the last row of the table. */
function footer() {
    const rows = screen.getAllByRole('row');

    return rows[rows.length - 1];
}

describe('PlatformHealthTable', () => {
    it('totals the portfolio in a closing row', () => {
        render(
            <PlatformHealthTable
                rows={[
                    org({ id: 'a', name: 'A', slug: 'a', users: 5, openFindings: 3, overdueFindings: 2, closureRate: 40 }),
                    org({ id: 'b', name: 'B', slug: 'b', users: 7, openFindings: 1, overdueFindings: 0, closureRate: 80 }),
                ]}
            />,
        );

        const totals = within(footer());
        expect(totals.getByText('All 2 organizations')).toBeInTheDocument();
        expect(totals.getByText('12')).toBeInTheDocument(); // users
        expect(totals.getByText('4')).toBeInTheDocument(); // open
        expect(totals.getByText('2')).toBeInTheDocument(); // overdue
        expect(totals.getByText('60%')).toBeInTheDocument(); // (40 + 80) / 2
    });

    it('averages closure over clients that have findings, not the whole portfolio', () => {
        render(
            <PlatformHealthTable
                rows={[
                    org({ id: 'a', name: 'A', slug: 'a', openFindings: 2, closureRate: 50 }),
                    // No findings at all — including it as 0% would drag a healthy portfolio down.
                    org({ id: 'b', name: 'B', slug: 'b', openFindings: 0, closureRate: 0 }),
                ]}
            />,
        );

        expect(within(footer()).getByText('50%')).toBeInTheDocument();
    });

    it('distinguishes "nothing to close" from "closed nothing"', () => {
        const { container } = render(
            <PlatformHealthTable
                rows={[
                    org({ id: 'a', name: 'Has findings', slug: 'a', openFindings: 4, closureRate: 0 }),
                    org({ id: 'b', name: 'No findings', slug: 'b', openFindings: 0, closureRate: 0 }),
                ]}
            />,
        );

        // Both sit at closureRate 0, but only one has anything to close. Rendering them the same
        // would make an untouched client look like a failing one.
        const rates = container.querySelectorAll('tbody .cell-rate');
        expect(rates[0].textContent).toBe('0%');
        expect(rates[1]).toHaveClass('none');
        expect(rates[1].textContent).toBe('—');
    });

    it('sorts by overdue first, breaking ties on open findings', () => {
        render(
            <PlatformHealthTable
                rows={[
                    org({ id: 'a', name: 'Quiet', slug: 'quiet', overdueFindings: 0, openFindings: 0 }),
                    org({ id: 'b', name: 'Busy', slug: 'busy', overdueFindings: 2, openFindings: 9 }),
                    org({ id: 'c', name: 'Tied', slug: 'tied', overdueFindings: 2, openFindings: 3 }),
                ]}
            />,
        );

        const names = screen.getAllByRole('link').map((node) => node.textContent);
        expect(names.slice(0, 3)).toEqual(['Busy', 'Tied', 'Quiet']);
    });

    it('re-sorts when a column header is pressed', async () => {
        const user = userEvent.setup();

        render(
            <PlatformHealthTable
                rows={[
                    org({ id: 'a', name: 'Few', slug: 'few', users: 2 }),
                    org({ id: 'b', name: 'Many', slug: 'many', users: 90 }),
                ]}
            />,
        );

        await user.click(screen.getByRole('button', { name: /users/i }));

        const names = screen.getAllByRole('link').map((node) => node.textContent);
        expect(names[0]).toBe('Many');
    });

    it('isolates the direction of a client name so an RTL name cannot reorder the row', () => {
        render(<PlatformHealthTable rows={[org({ name: 'شركة الإتقان للمقاولات والإنشاءات' })]} />);

        expect(screen.getByText('شركة الإتقان للمقاولات والإنشاءات')).toHaveAttribute('dir', 'auto');
    });

    it('states that a client has no consultant rather than leaving the cell blank', () => {
        render(<PlatformHealthTable rows={[org({ consultants: [] })]} />);

        expect(screen.getByText('Unassigned')).toBeInTheDocument();
        expect(within(footer()).getByText('1 unassigned')).toBeInTheDocument();
    });

    it('shows five clients at a time and pages past that', async () => {
        const user = userEvent.setup();
        const many = Array.from({ length: 7 }, (_, index) =>
            org({ id: `t${index}`, name: `Client ${index}`, slug: `c${index}`, users: 100 - index }),
        );

        render(<PlatformHealthTable rows={many} />);

        expect(screen.getAllByRole('row')).toHaveLength(7); // header + 5 rows + totals
        expect(screen.getByText(/Showing/)).toHaveTextContent('Showing 1–5 of 7 organizations');

        await user.click(screen.getByRole('button', { name: 'Next page' }));

        expect(screen.getByText(/Showing/)).toHaveTextContent('Showing 6–7 of 7 organizations');
        expect(screen.getAllByRole('row')).toHaveLength(4); // header + 2 rows + totals
    });

    it('carries no pagination controls when everything already fits', () => {
        render(<PlatformHealthTable rows={[org(), org({ id: 'b', name: 'B', slug: 'b' })]} />);

        expect(screen.queryByRole('button', { name: 'Next page' })).not.toBeInTheDocument();
    });

    it('totals the whole scope, not the visible page', () => {
        const many = Array.from({ length: 7 }, (_, index) =>
            org({ id: `t${index}`, name: `Client ${index}`, slug: `c${index}`, users: 10 }),
        );

        render(<PlatformHealthTable rows={many} />);

        // A footer that only summed the five visible rows would be a different, less useful figure.
        expect(within(footer()).getByText('70')).toBeInTheDocument();
        expect(within(footer()).getByText('All 7 organizations')).toBeInTheDocument();
    });

    it('returns to the first page when the order changes underneath', async () => {
        const user = userEvent.setup();
        const many = Array.from({ length: 7 }, (_, index) =>
            org({ id: `t${index}`, name: `Client ${index}`, slug: `c${index}`, users: index }),
        );

        render(<PlatformHealthTable rows={many} />);
        await user.click(screen.getByRole('button', { name: 'Next page' }));
        expect(screen.getByText(/Showing/)).toHaveTextContent('Showing 6–7');

        // Re-sorting rebuilds the order, so staying on page 2 would drop the reader into the
        // middle of a list they have just reordered.
        await user.click(screen.getByRole('button', { name: /users/i }));
        expect(screen.getByText(/Showing/)).toHaveTextContent('Showing 1–5');
    });
});
