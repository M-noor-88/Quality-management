import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import Login from '@/Pages/Platform/Auth/Login';

const post = vi.fn();

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    useForm: () => ({
        data: { email: '', password: '', remember: true },
        errors: {},
        processing: false,
        setData: vi.fn(),
        reset: vi.fn(),
        post,
    }),
}));

/** The `.ks` tile's value, found via its uppercase mono label. */
function tile(label: string): string | undefined {
    return screen.getByText(label).closest('.ks')?.querySelector('.v')?.textContent ?? undefined;
}

const STATS = { organizations: 6, standards: 6, consultants: 2 };

describe('Platform Console sign in', () => {
    it('shows the three figures the Console actually manages', () => {
        render(<Login stats={STATS} sessionLifetime={120} />);

        // Two tiles share the value 6, so each is read through its own tile.
        expect(tile('Orgs')).toBe('6');
        expect(tile('Standards')).toBe('6');
        expect(tile('Consultants')).toBe('2');
    });

    it('states the real session window rather than a hardcoded claim', () => {
        render(<Login stats={STATS} sessionLifetime={120} />);

        expect(screen.getByText(/Sessions close automatically after 2 hours/)).toBeInTheDocument();
    });

    it('humanises a non-round session lifetime', () => {
        render(<Login stats={STATS} sessionLifetime={90} />);

        expect(screen.getByText(/after 90 minutes/)).toBeInTheDocument();
    });

    it('hides the strip on a fresh install instead of showing three zeros', () => {
        render(
            <Login stats={{ organizations: 0, standards: 0, consultants: 0 }} sessionLifetime={120} />,
        );

        expect(screen.queryByText('Orgs')).not.toBeInTheDocument();
        // The form itself must still be there — the strip is decoration, the sign-in is not.
        expect(screen.getByRole('button', { name: 'Sign in' })).toBeInTheDocument();
    });

    it('renders the email and password fields wired to their labels', () => {
        render(<Login stats={STATS} sessionLifetime={120} />);

        expect(screen.getByLabelText(/Email/)).toHaveAttribute('type', 'email');
        expect(screen.getByLabelText(/Password/)).toHaveAttribute('type', 'password');
        expect(screen.getByLabelText('Keep me signed in')).toBeChecked();
    });
});
