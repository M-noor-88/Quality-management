import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import type { ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import Index from '@/Pages/Platform/Standards/Index';

const patch = vi.fn();
/** What the confirmation dialog resolves to for the test that follows. */
let confirmed = true;

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    router: { patch: (...a: unknown[]) => patch(...a) },
    useForm: () => ({
        data: { name: '' },
        setData: vi.fn(),
        post: vi.fn(),
        put: vi.fn(),
        reset: vi.fn(),
        clearErrors: vi.fn(),
        processing: false,
        errors: {},
    }),
}));
vi.mock('@/Layouts/PlatformLayout', () => ({
    PlatformLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));
vi.mock('@/Components/ui/confirm', () => ({
    useConfirm: () => () => Promise.resolve(confirmed),
}));

afterEach(() => {
    patch.mockClear();
    confirmed = true;
});

describe('Platform/Standards', () => {
    it('shows an empty state with no standards', () => {
        render(<Index standards={[]} />);
        expect(screen.getByText(/No standards yet/i)).toBeInTheDocument();
    });

    it('lists standards and deactivates an active one once confirmed', async () => {
        render(
            <Index
                standards={[
                    { id: 1, name: 'ISO 9001:2015', isActive: true, orgCount: 2 },
                    { id: 2, name: 'ISO 27001:2022', isActive: false, orgCount: 0 },
                ]}
            />,
        );

        // A standard in use appears twice: once in the catalog, once in the "Most used" bars.
        expect(screen.getAllByText('ISO 9001:2015').length).toBeGreaterThan(0);
        expect(screen.getByText('ISO 27001:2022')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /Deactivate/i }));
        await waitFor(() =>
            expect(patch).toHaveBeenCalledWith(
                '/standards/1/active',
                { active: false },
                { preserveScroll: true },
            ),
        );
    });

    it('leaves the standard alone when the confirmation is dismissed', async () => {
        confirmed = false;
        render(<Index standards={[{ id: 1, name: 'ISO 9001:2015', isActive: true, orgCount: 2 }]} />);

        fireEvent.click(screen.getByRole('button', { name: /Deactivate/i }));
        await waitFor(() => expect(patch).not.toHaveBeenCalled());
    });

    it('reactivates an inactive standard without asking', async () => {
        render(<Index standards={[{ id: 2, name: 'ISO 27001:2022', isActive: false, orgCount: 0 }]} />);

        fireEvent.click(screen.getByRole('button', { name: /Reactivate/i }));
        await waitFor(() =>
            expect(patch).toHaveBeenCalledWith(
                '/standards/2/active',
                { active: true },
                { preserveScroll: true },
            ),
        );
    });
});
