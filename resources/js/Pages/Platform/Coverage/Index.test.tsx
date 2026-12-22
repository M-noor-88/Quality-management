import { render, screen, within } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import CoverageIndex from '@/Pages/Platform/Coverage/Index';
import type { CoverageClient, CoveragePayload, CoverageRosterRow } from '@/types';

vi.mock('@inertiajs/react', () => ({
    // `OrgAvatar` reads the shared `orgLogos` map to resolve a client's logo by slug, so
    // anything rendering an organization needs `usePage` on the mock. Empty map = monograms.
    usePage: () => ({ props: { orgLogos: {} } }),
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => (
        <a href={href}>{children}</a>
    ),
}));
vi.mock('@/Layouts/PlatformLayout', () => ({
    PlatformLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

function client(partial: Partial<CoverageClient> = {}): CoverageClient {
    return {
        id: 'c1',
        name: 'Acme Manufacturing',
        slug: 'acme',
        status: 'active',
        primaryStandard: 'ISO 9001:2015',
        setupCompleted: true,
        coverage: 'covered',
        owners: [],
        window: 30,
        daysSilent: null,
        lastContactAt: null,
        assignedSince: null,
        lastActivityAt: null,
        daysSinceOnboarding: 90,
        openFindings: 0,
        overdueFindings: 0,
        users: 5,
        ...partial,
    };
}

function rosterRow(partial: Partial<CoverageRosterRow> = {}): CoverageRosterRow {
    return {
        id: 1,
        name: 'Tariq Alharbi',
        clients: 2,
        onboarding: 1,
        live: 1,
        openFindings: 9,
        overdueFindings: 2,
        silentClients: 0,
        oldestSilentDays: 4,
        lastContactAt: '2026-08-25T09:00:00Z',
        ...partial,
    };
}

function payload(partial: Partial<CoveragePayload> = {}): CoveragePayload {
    return {
        summary: { clients: 3, covered: 1, atRisk: 1, uncovered: 1, consultants: 2, idle: 1 },
        segments: [
            { key: 'covered', label: 'Covered', count: 1, tone: 'ok' },
            { key: 'at_risk', label: 'At risk', count: 1, tone: 'warn' },
            { key: 'uncovered', label: 'Uncovered', count: 1, tone: 'danger' },
        ],
        uncovered: [
            client({ id: 'c2', name: 'Orphan Industries', slug: 'orphan', coverage: 'uncovered' }),
        ],
        silent: [
            client({
                id: 'c3',
                name: 'Quiet Foods',
                slug: 'quiet',
                coverage: 'at_risk',
                daysSilent: 75,
                lastContactAt: '2026-06-12T09:00:00Z',
                owners: [
                    {
                        id: 1,
                        name: 'Tariq Alharbi',
                        lastContactAt: '2026-06-12T09:00:00Z',
                        daysSilent: 75,
                    },
                ],
            }),
        ],
        roster: [
            rosterRow(),
            rosterRow({
                id: 2,
                name: 'Idle Consultant',
                clients: 0,
                onboarding: 0,
                live: 0,
                openFindings: 0,
                overdueFindings: 0,
                oldestSilentDays: null,
                lastContactAt: null,
            }),
        ],
        load: [
            { label: 'Tariq Alharbi', meta: '9 open · 2 clients', percent: 100, tone: null },
            { label: 'Idle Consultant', meta: 'available', percent: 0, tone: null },
        ],
        standards: [{ code: 'ISO 45001:2018', clients: 2, consultants: 1 }],
        assignments: [
            {
                id: 7,
                action: 'assigned_consultant',
                actor: 'Super Admin',
                tenant: 'Acme Manufacturing',
                tenantSlug: 'acme',
                consultant: 'Tariq Alharbi',
                createdAt: '2026-08-20T10:00:00Z',
            },
        ],
        thresholds: { live: 30, onboarding: 14 },
        refreshedAt: '2026-08-26T08:00:00Z',
        ...partial,
    };
}

describe('Platform/Coverage/Index', () => {
    it('leads with the covered-of-total denominator, never a bare count', () => {
        render(<CoverageIndex coverage={payload()} />);

        expect(screen.getByText('1 of 3 clients covered')).toBeInTheDocument();
        // The thresholds are stated, because a reader cannot infer "at risk" from the bar alone.
        expect(
            screen.getByText(/opened it in 14 days while it is still onboarding/i),
        ).toBeInTheDocument();
    });

    it('separates the client with no consultant from the one whose consultant went quiet', () => {
        render(<CoverageIndex coverage={payload()} />);

        expect(screen.getByText('No consultant assigned')).toBeInTheDocument();
        expect(screen.getByText('Orphan Industries')).toBeInTheDocument();

        expect(screen.getByText('Assigned, but nobody has opened it')).toBeInTheDocument();
        expect(screen.getByText('Quiet Foods')).toBeInTheDocument();
        // The silent row names the owner — a delivery problem belongs to a person.
        expect(screen.getByText(/Tariq Alharbi · last opened/)).toBeInTheDocument();
        expect(screen.getByText('75 days')).toBeInTheDocument();
    });

    it('says the all-clear out loud when nothing is drifting', () => {
        render(
            <CoverageIndex
                coverage={payload({
                    uncovered: [],
                    silent: [],
                    summary: {
                        clients: 3,
                        covered: 3,
                        atRisk: 0,
                        uncovered: 0,
                        consultants: 2,
                        idle: 0,
                    },
                    segments: [
                        { key: 'covered', label: 'Covered', count: 3, tone: 'ok' },
                        { key: 'at_risk', label: 'At risk', count: 0, tone: 'warn' },
                        { key: 'uncovered', label: 'Uncovered', count: 0, tone: 'danger' },
                    ],
                })}
            />,
        );

        expect(screen.getByText(/Nothing is drifting/i)).toBeInTheDocument();
        expect(screen.queryByText('No consultant assigned')).not.toBeInTheDocument();
    });

    it('reads an idle consultant as available capacity, not a row of zeros', () => {
        render(<CoverageIndex coverage={payload()} />);

        expect(screen.getAllByText('Available').length).toBeGreaterThan(0);
        expect(screen.getByText('available')).toBeInTheDocument();
        expect(screen.getByText(/no clients — spare capacity/i)).toBeInTheDocument();
    });

    it('shows what each consultant carries, with the longest-untouched client', () => {
        render(<CoverageIndex coverage={payload()} />);

        const header = screen.getByRole('columnheader', { name: /longest untouched/i });
        const roster = header.closest('table');
        expect(roster).not.toBeNull();

        expect(
            within(roster as HTMLElement).getByText('Tariq Alharbi', { selector: '.cell-name' }),
        ).toBeInTheDocument();
        expect(screen.getByText('1 onboarding · 1 live')).toBeInTheDocument();
    });

    it('flags a standard the portfolio depends on one consultant for', () => {
        render(<CoverageIndex coverage={payload()} />);

        expect(screen.getByText(/rests on a single consultant/i)).toBeInTheDocument();
        expect(screen.getByText(/assignments, not certifications/i)).toBeInTheDocument();
    });

    it('renders the assignment history as who moved whom', () => {
        // The panel is a table now rather than a feed: the same five facts, but as columns that
        // align down the page and can be paginated. The assertion moves to the row, and gains the
        // direction word — §28 says the change must not be carried by colour alone.
        render(<CoverageIndex coverage={payload()} />);

        expect(screen.getByText('Assignment history')).toBeInTheDocument();

        const row = screen.getByRole('link', { name: 'Acme Manufacturing' }).closest('tr');

        expect(row).not.toBeNull();
        expect(row).toHaveTextContent('Tariq Alharbi');
        expect(row).toHaveTextContent('Assigned');
        expect(row).toHaveTextContent('Super Admin');
    });

    it('instructs rather than apologises when there are no clients at all', () => {
        render(
            <CoverageIndex
                coverage={payload({
                    summary: {
                        clients: 0,
                        covered: 0,
                        atRisk: 0,
                        uncovered: 0,
                        consultants: 0,
                        idle: 0,
                    },
                    uncovered: [],
                    silent: [],
                    roster: [],
                    load: [],
                    standards: [],
                    assignments: [],
                })}
            />,
        );

        expect(screen.getByText('No active clients')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /onboard organization/i })).toBeInTheDocument();
        expect(screen.queryByText('Roster load')).not.toBeInTheDocument();
    });
});
