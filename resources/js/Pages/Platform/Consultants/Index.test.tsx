import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import type { ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import Index from '@/Pages/Platform/Consultants/Index';
import type { ConsultantRow } from '@/types';

const patch = vi.fn();
let flash: { temporaryPassword?: { email: string; password: string } } = {};

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => (
        <a href={href}>{children}</a>
    ),
    router: { patch: (...a: unknown[]) => patch(...a) },
    useForm: () => ({
        data: { name: '', email: '' },
        setData: vi.fn(),
        post: vi.fn(),
        processing: false,
        errors: {},
        reset: vi.fn(),
    }),
    usePage: () => ({ props: { flash } }),
}));
vi.mock('@/Layouts/PlatformLayout', () => ({
    PlatformLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));
vi.mock('@/Components/ui/confirm', () => ({ useConfirm: () => () => Promise.resolve(true) }));

function consultant(partial: Partial<ConsultantRow> = {}): ConsultantRow {
    return {
        id: 1,
        name: 'Sarah',
        email: 'sarah@qms.test',
        isActive: true,
        assignedCount: 2,
        createdAt: '2026-05-04T09:00:00Z',
        ...partial,
    };
}

afterEach(() => {
    patch.mockClear();
    flash = {};
});

describe('Platform/Consultants', () => {
    it('shows an empty state with no consultants', () => {
        render(<Index consultants={[]} />);
        expect(screen.getByText(/No consultants yet/i)).toBeInTheDocument();
    });

    it('lists a consultant and deactivates it', async () => {
        render(<Index consultants={[consultant()]} />);

        expect(screen.getByText('Sarah')).toBeInTheDocument();
        expect(screen.getByText('sarah@qms.test')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /Deactivate/i }));
        await waitFor(() =>
            expect(patch).toHaveBeenCalledWith(
                '/consultants/1/active',
                { active: false },
                { preserveScroll: true },
            ),
        );
    });

    it('reactivates an inactive consultant without confirmation', async () => {
        render(<Index consultants={[consultant({ isActive: false })]} />);

        fireEvent.click(screen.getByRole('button', { name: /Reactivate/i }));
        await waitFor(() =>
            expect(patch).toHaveBeenCalledWith(
                '/consultants/1/active',
                { active: true },
                { preserveScroll: true },
            ),
        );
    });

    it('shows the one-time temporary password after creation', () => {
        flash = { temporaryPassword: { email: 'sarah@qms.test', password: 'Sup3rSecret!' } };
        render(<Index consultants={[consultant()]} />);
        // The password sits in a read-only `.copy-field` input so it can be selected and copied.
        expect(screen.getByDisplayValue('Sup3rSecret!')).toBeInTheDocument();
    });
});
