import { render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import { HealthStorage } from '@/Components/platform/HealthStorage';
import type { HealthStorage as HealthStoragePayload } from '@/types';

vi.mock('@inertiajs/react', () => ({
    // `OrgAvatar` resolves a client's logo from the shared `orgLogos` map, so anything that
    // renders an organization needs `usePage` on the mock. Empty map = monogram fallback.
    usePage: () => ({ props: { orgLogos: {} } }),
    Link: ({ children, href, dir }: { children: ReactNode; href: string; dir?: string }) => (
        <a href={href} dir={dir}>
            {children}
        </a>
    ),
}));

function storage(partial: Partial<HealthStoragePayload> = {}): HealthStoragePayload {
    return {
        measured: true,
        totalBytes: 10_485_760,
        clients: 2,
        scope: 5,
        growthBytes: null,
        spanDays: null,
        top: [
            {
                id: 't1',
                name: 'Acme Ltd',
                slug: 'acme',
                status: 'active',
                bytes: 9_437_184,
                share: 90,
            },
            {
                id: 't2',
                name: 'Beta Ltd',
                slug: 'beta',
                status: 'active',
                bytes: 1_048_576,
                share: 10,
            },
        ],
        ...partial,
    };
}

describe('HealthStorage', () => {
    it('draws no growth figure until two daily snapshots exist', () => {
        // Rule 1: a trend that cannot be measured is not drawn, and the panel says so rather than
        // implying the footprint has been flat.
        render(<HealthStorage storage={storage({ growthBytes: null, spanDays: null })} />);

        expect(screen.getByText(/No trend yet/)).toBeInTheDocument();
    });

    it('states the span it actually measured, not the window it asked for', () => {
        // Rule 2. The rollup may have been running for less than 30 days, and claiming otherwise
        // is the easiest lie on any dashboard.
        render(<HealthStorage storage={storage({ growthBytes: 2_097_152, spanDays: 6 })} />);

        expect(screen.getByText(/over 6 days/)).toBeInTheDocument();
    });

    it('does not present a pre-rollup zero as a measurement', () => {
        // Rule 5: zero and "not measured" are different facts. Before the first rollup the column
        // default is 0, and rendering that as a footprint would be a fabricated number.
        render(<HealthStorage storage={storage({ measured: false, totalBytes: 0, top: [] })} />);

        expect(screen.getByText('Not measured yet')).toBeInTheDocument();
        expect(screen.queryByText('0 B')).not.toBeInTheDocument();
    });

    it('gives the client count a denominator', () => {
        // Rule 7: the total is of the whole scope, and the label says so — the table lists only
        // the clients carrying evidence, which is not the same as the whole portfolio.
        render(<HealthStorage storage={storage({ clients: 2, scope: 5 })} />);

        const foot = screen.getByText(/clients carry/);

        expect(foot).toHaveTextContent('2');
        expect(foot).toHaveTextContent('5');
    });

    it('isolates client names for bidirectional text', () => {
        // Rule 16: production data is Arabic inside an English LTR layout, and an un-isolated RTL
        // run reorders the words around it.
        render(<HealthStorage storage={storage()} />);

        expect(screen.getByRole('link', { name: 'Acme Ltd' })).toHaveAttribute('dir', 'auto');
    });

    it('says an empty result is a measurement rather than a gap', () => {
        render(<HealthStorage storage={storage({ clients: 0, top: [], totalBytes: 0 })} />);

        expect(screen.getByText(/No client has uploaded evidence yet/)).toBeInTheDocument();
    });
});
