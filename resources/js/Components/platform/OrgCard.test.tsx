import { render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import { OrgCard } from '@/Components/platform/OrgCard';
import type { Organization } from '@/types';

// `OrgAvatar` reads the shared `orgLogos` map rather than a prop, so the mock has to supply it.
const orgLogos: Record<string, string> = {};

vi.mock('@inertiajs/react', () => ({
    usePage: () => ({ props: { orgLogos } }),
    Link: ({
        children,
        href,
        className,
    }: {
        children: ReactNode;
        href: string;
        className?: string;
    }) => (
        <a href={href} className={className}>
            {children}
        </a>
    ),
}));

function org(partial: Partial<Organization> = {}): Organization {
    return {
        id: 't1',
        name: 'Acme Manufacturing',
        slug: 'acme',
        status: 'active',
        primaryStandard: 'ISO 9001',
        usersCount: 12,
        dashboardsCount: 2,
        standardsInUse: ['ISO 9001', 'ISO 14001'],
        setupCompleted: true,
        createdAt: '2026-01-04T09:00:00+00:00',
        findingsOpen: 7,
        findingsOverdue: 2,
        closureRate: 82,
        lastActivityAt: '2026-08-25T09:00:00+00:00',
        measured: true,
        consultants: [{ id: 1, name: 'Sara Haddad' }],
        ...partial,
    };
}

describe('OrgCard', () => {
    it('does not present an unmeasured client as a clean one', () => {
        // The rule the whole page turns on. A client the rollup has never reached returns 0 open
        // and 0 overdue; rendering those as figures says "nothing wrong here" about a client
        // nobody has looked at (§5 rule 5).
        render(<OrgCard org={org({ measured: false, findingsOpen: 0, findingsOverdue: 0 })} />);

        expect(screen.getByText(/Not measured yet/)).toBeInTheDocument();
        expect(screen.queryByText('0')).not.toBeInTheDocument();
    });

    it('shows a measured zero as a real figure', () => {
        render(<OrgCard org={org({ measured: true, findingsOpen: 0, findingsOverdue: 0 })} />);

        expect(screen.queryByText(/Not measured yet/)).not.toBeInTheDocument();
        expect(screen.getAllByText('0').length).toBeGreaterThan(0);
    });

    it('shows an em dash rather than 0% when there is nothing to close', () => {
        // Rule 5 again: "closed nothing" and "had nothing to close" must not render the same.
        render(<OrgCard org={org({ closureRate: null })} />);

        expect(screen.queryByText('0%')).not.toBeInTheDocument();
    });

    it('names the consultant, and says so when there is none', () => {
        render(<OrgCard org={org({ consultants: [] })} />);
        expect(screen.getByText('No consultant assigned')).toBeInTheDocument();
    });

    it('flags a client still in setup instead of its consultant', () => {
        render(<OrgCard org={org({ setupCompleted: false })} />);

        expect(screen.getByText(/Still building its quality system/)).toBeInTheDocument();
    });

    it('isolates client names for bidirectional text', () => {
        // Rule 16: production names are Arabic inside an English LTR layout.
        render(<OrgCard org={org()} />);

        expect(screen.getByText('Acme Manufacturing')).toHaveAttribute('dir', 'auto');
    });

    it('falls back to a monogram when the client has no logo', () => {
        delete orgLogos.acme;

        const { container } = render(<OrgCard org={org()} />);

        expect(container.querySelector('img')).toBeNull();
        expect(screen.getByText('AM')).toBeInTheDocument();
    });

    it('renders the logo from the shared map, keyed by slug', () => {
        // The mark is not a prop on the payload: any surface that draws an organization looks it
        // up by slug, which is what makes it appear everywhere without ten payloads carrying it.
        orgLogos.acme = '/organizations/acme/logo?v=1';

        const { container } = render(<OrgCard org={org()} />);

        expect(container.querySelector('img')).toHaveAttribute(
            'src',
            '/organizations/acme/logo?v=1',
        );

        delete orgLogos.acme;
    });
});
