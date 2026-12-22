import { render, screen, fireEvent } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import Welcome from '@/Pages/Welcome';

// A controllable useForm: `post` invokes the success callback so we can exercise the thank-you state.
const post = vi.fn((_url: string, opts?: { onSuccess?: () => void }) => opts?.onSuccess?.());
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => <a href={href}>{children}</a>,
    useForm: () => ({
        data: { name: '', company: '', email: '', message: '', website: '' },
        setData: vi.fn(),
        post,
        reset: vi.fn(),
        processing: false,
        errors: {},
    }),
}));

describe('Welcome (marketing landing)', () => {
    it('renders the hero, a real feature, and the standards strip', () => {
        render(<Welcome />);
        expect(screen.getByRole('heading', { name: /without code/i })).toBeInTheDocument();
        expect(screen.getByText('No-code QMS builder')).toBeInTheDocument();
        expect(screen.getByText('ISO 9001')).toBeInTheDocument();
    });

    it('links guests to the Platform Console', () => {
        render(<Welcome />);
        const links = screen.getAllByRole('link', { name: /platform login/i });
        expect(links.length).toBeGreaterThan(0);
        expect(links[0]).toHaveAttribute('href', '/login');
    });

    it('shows a thank-you state after submitting the contact form', () => {
        render(<Welcome />);
        expect(screen.getByLabelText('Name')).toBeInTheDocument();
        expect(screen.getByLabelText('Work email')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /send message/i }));

        expect(post).toHaveBeenCalledWith('/leads', expect.any(Object));
        expect(screen.getByText(/message sent/i)).toBeInTheDocument();
    });
});
