import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import Show from '@/Pages/Reports/Show';
import type { ReportFilterOptions } from '@/types';

const get = vi.fn();
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => (
        <a href={href}>{children}</a>
    ),
    router: { get: (...a: unknown[]) => get(...a) },
    usePage: () => ({ props: { appName: 'QMS' } }),
}));
vi.mock('@/Layouts/AppLayout', () => ({
    AppLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const report = {
    key: 'findings_register',
    title: 'Findings Register',
    description: 'Every non-conformity.',
};

const filterOptions: ReportFilterOptions = {
    departments: [{ id: 1, name: 'Quality' }],
    managementSystems: [{ id: 1, name: 'ISO 9001' }],
    statuses: [
        { value: 'open', label: 'Open' },
        { value: 'closed', label: 'Closed' },
    ],
};

const baseProps = {
    report,
    filterOptions,
    filters: {},
};

describe('Reports/Show', () => {
    it('renders the register table with columns and rows (data state)', () => {
        render(
            <Show
                {...baseProps}
                columns={['Title', 'Status']}
                rows={[
                    ['NC-1', 'Open'],
                    ['NC-2', 'Closed'],
                ]}
            />,
        );

        expect(screen.getByText('Title')).toBeInTheDocument();
        expect(screen.getByText('NC-1')).toBeInTheDocument();
        expect(screen.getByText('NC-2')).toBeInTheDocument();
        expect(screen.getByText('2 rows')).toBeInTheDocument();
    });

    it('shows the empty state when there are no rows', () => {
        render(<Show {...baseProps} columns={['Title', 'Status']} rows={[]} />);
        expect(screen.getByText(/No records match/i)).toBeInTheDocument();
    });

    it('renders the Export menu (disabled when there are no rows)', () => {
        const { rerender } = render(<Show {...baseProps} columns={['Title']} rows={[['NC-1']]} />);
        expect(screen.getByRole('button', { name: /Export/i })).toBeEnabled();

        rerender(<Show {...baseProps} columns={['Title']} rows={[]} />);
        expect(screen.getByRole('button', { name: /Export/i })).toBeDisabled();
    });

    it('re-queries via Inertia when a filter changes', () => {
        get.mockClear();
        render(<Show {...baseProps} columns={['Title', 'Status']} rows={[['NC-1', 'Open']]} />);

        fireEvent.change(screen.getByLabelText('Status'), { target: { value: 'closed' } });

        expect(get).toHaveBeenCalledWith(
            '/reports/findings_register',
            { status: 'closed' },
            expect.objectContaining({ preserveState: true, preserveScroll: true, replace: true }),
        );
    });
});
