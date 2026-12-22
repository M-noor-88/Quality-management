import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import Dashboard from '@/Pages/Platform/Dashboard';
import type { ChartData, PlatformAnalytics, PlatformOrgHealth, PlatformTrendCard } from '@/types';

// The `className` passthrough matters: several cards and queue items *are* Links, so a mock that
// drops it would silently hide them from every class-based assertion below.
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({
        children,
        href,
        className,
        title,
    }: {
        children: ReactNode;
        href: string;
        className?: string;
        title?: string;
    }) => (
        <a href={href} className={className} title={title}>
            {children}
        </a>
    ),
    router: { reload: vi.fn(), post: vi.fn() },
    usePage: () => ({ props: { appName: 'QMS' }, url: '/dashboard' }),
}));
vi.mock('@/Layouts/PlatformLayout', () => ({
    PlatformLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

function line(name: string): ChartData {
    return {
        type: 'line',
        format: 'number',
        categories: ['2026-08-01', '2026-08-02'],
        series: [{ name, data: [1, 2] }],
    };
}

/** A card with a real measured series — two or more points. */
function measured(
    value: number,
    series: number[],
    polarity: PlatformTrendCard['polarity'],
): PlatformTrendCard {
    const deltaAbs = value - series[0];

    return {
        value,
        polarity,
        series,
        deltaAbs,
        deltaPct: series[0] > 0 ? Math.round((deltaAbs / series[0]) * 1000) / 10 : null,
        spanDays: series.length - 1,
    };
}

/** A card the history cannot support yet — the shape the server sends before two snapshots exist. */
function unmeasured(
    value: number | null,
    polarity: PlatformTrendCard['polarity'],
): PlatformTrendCard {
    return { value, polarity, series: [], deltaAbs: null, deltaPct: null, spanDays: null };
}

function org(partial: Partial<PlatformOrgHealth> = {}): PlatformOrgHealth {
    return {
        id: 't1',
        name: 'Acme Ltd',
        slug: 'acme',
        status: 'active',
        users: 5,
        openFindings: 0,
        overdueFindings: 0,
        closureRate: 100,
        setupCompleted: true,
        standards: ['ISO 9001'],
        consultants: ['S. Nour'],
        lastActivity: null,
        onboardedAt: null,
        sparkline: [],
        ...partial,
    };
}

function analytics(partial: Partial<PlatformAnalytics> = {}): PlatformAnalytics {
    return {
        kpis: {
            organizations: 4,
            active: 3,
            suspended: 1,
            archived: 0,
            users: 7,
            setupCompletionRate: 50,
            setupCompleted: 2,
            openFindings: 4,
            overdueFindings: 1,
            avgClosureRate: 62.5,
            standardsInUse: 2,
            clientsWithOpenFindings: 3,
            clientsWithOverdue: 1,
        },
        cards: {
            organizations: measured(4, [2, 3, 4], 'higher-is-better'),
            users: measured(7, [5, 6, 7], 'higher-is-better'),
            openFindings: measured(4, [8, 6, 4], 'lower-is-better'),
            overdueFindings: measured(1, [0, 0, 1], 'lower-is-better'),
            setupRate: unmeasured(50, 'higher-is-better'),
        },
        statusMix: [
            { key: 'active', label: 'Active', count: 3, percent: 75 },
            { key: 'suspended', label: 'Suspended', count: 1, percent: 25 },
        ],
        queue: [],
        health: [],
        trends: {
            findings: line('Open'),
            orgGrowth: line('Organizations'),
            users: null,
            setup: null,
        },
        byStandard: [{ label: 'ISO 9001', count: 3, percent: 75 }],
        onboarding: {
            stages: { provisioning: 0, awaiting_admin: 1, building: 1, live: 2 },
            stalled: 0,
            oldestStalledDays: null,
            stalledAfterDays: 14,
        },
        coverage: {
            consultants: [
                { id: 1, name: 'S. Nour', clients: 3, openFindings: 4 },
                { id: 2, name: 'M. Idris', clients: 0, openFindings: 0 },
            ],
            unassignedClients: 1,
            busiest: 3,
        },
        activity: [],
        historyDays: 3,
        refreshedAt: null,
        ...partial,
    };
}

function renderDashboard(props: { analytics?: PlatformAnalytics; isSuperAdmin?: boolean } = {}) {
    return render(
        <Dashboard
            analytics={props.analytics ?? analytics()}
            isSuperAdmin={props.isSuperAdmin ?? true}
        />,
    );
}

describe('Platform/Dashboard (portfolio control plane)', () => {
    it('renders the headline figures, each with its supporting detail', () => {
        const { container } = renderDashboard();

        expect(screen.getByText('ORGANIZATIONS')).toBeInTheDocument();
        expect(screen.getByText('USERS')).toBeInTheDocument();
        expect(screen.getByText('OPEN FINDINGS')).toBeInTheDocument();
        expect(screen.getByText('OVERDUE')).toBeInTheDocument();
        expect(screen.getByText('SETUP COMPLETE')).toBeInTheDocument();

        // A figure without a denominator is decoration. Every card carries one.
        const footers = [...container.querySelectorAll('.kpi .kpi-foot')].map(
            (node) => node.textContent ?? '',
        );

        expect(footers).toHaveLength(5);
        expect(footers[0]).toContain('3 active');
        expect(footers[1]).toContain('1.8 per client on average'); // 7 users / 4 clients
        expect(footers[2]).toContain('across 3 of 4 clients');
        expect(footers[2]).toContain('62.5% average closure');
        expect(footers[3]).toContain('past the agreed due date in 1 client');
        expect(footers[4]).toContain('2 of 4 clients have finished');
    });

    it('colours a delta by meaning, not by sign', () => {
        const { container } = renderDashboard();

        // Open findings fell 8 → 4. Falling is *good* for this metric, so the chip must be `good`
        // even though the arrow points down. This is the assertion that stops the classic bug.
        const good = container.querySelectorAll('.kpi-trend.good');
        const bad = container.querySelectorAll('.kpi-trend.bad');

        // organizations 2→4 and users 5→7 (rising, higher-is-better) and openFindings 8→4
        // (falling, lower-is-better) are good; overdue 0→1 (rising, lower-is-better) is bad.
        expect(good).toHaveLength(3);
        expect(bad).toHaveLength(1);
    });

    it('says so rather than drawing a flat line when there is no measurable trend', () => {
        renderDashboard();

        expect(screen.getByText(/needs two daily snapshots/i)).toBeInTheDocument();
    });

    it('shows the all-clear when the work queue is empty', () => {
        renderDashboard();

        expect(screen.getByText(/Nothing needs attention/i)).toBeInTheDocument();
    });

    it('lists the work queue newest concern first, with a link to the rows behind it', () => {
        renderDashboard({
            analytics: analytics({
                queue: [
                    {
                        key: 'suspended',
                        count: 1,
                        label: 'suspended account',
                        detail: 'every user is locked out',
                        tone: 'danger',
                        href: '/organizations',
                    },
                ],
            }),
        });

        expect(screen.getByText('suspended account')).toBeInTheDocument();
        expect(screen.getByText('every user is locked out')).toBeInTheDocument();
        expect(screen.queryByText(/Nothing needs attention/i)).not.toBeInTheDocument();
    });

    it('surfaces the most severe reason per organization in the triage list', () => {
        const { container } = renderDashboard({
            analytics: analytics({
                health: [
                    org({
                        id: 't1',
                        name: 'Overdue Co',
                        slug: 'overdue',
                        openFindings: 5,
                        overdueFindings: 2,
                    }),
                    org({ id: 't2', name: 'In-Setup Co', slug: 'in-setup', setupCompleted: false }),
                    org({ id: 't3', name: 'Healthy Co', slug: 'healthy' }),
                ],
            }),
        });

        expect(screen.getByText('Needs attention')).toBeInTheDocument();
        expect(screen.getByText('2 findings past the agreed due date')).toBeInTheDocument();
        expect(screen.getByText('Still building its quality system')).toBeInTheDocument();

        // Overdue Co carries overdue findings AND open findings. It must be flagged once, under
        // the more severe reason — the triage list is a shortlist, not every reason it qualifies
        // for. (The health table below legitimately lists every org, so scope to the card.)
        const triage = container.querySelector('.card:has(.list-link)');
        expect(triage?.querySelectorAll('.list-link')).toHaveLength(2);
        expect(screen.queryByText(/awaiting a corrective action/i)).not.toBeInTheDocument();
    });

    it('shows the all-clear when every organization is healthy', () => {
        renderDashboard({ analytics: analytics({ health: [org()] }) });

        expect(screen.getByText(/Every client is active, staffed, set up/i)).toBeInTheDocument();
    });

    it('backs the all-clear with the clients that moved most recently', () => {
        const { container } = renderDashboard({
            analytics: analytics({
                health: [
                    org({
                        id: 'a',
                        name: 'Stale Co',
                        slug: 'stale',
                        lastActivity: '2026-01-02T09:00:00+00:00',
                    }),
                    org({
                        id: 'b',
                        name: 'Fresh Co',
                        slug: 'fresh',
                        lastActivity: '2026-08-24T09:00:00+00:00',
                    }),
                    org({ id: 'c', name: 'Silent Co', slug: 'silent', lastActivity: null }),
                ],
            }),
        });

        // "Nothing needs attention" is a dead end on its own — the clear state still owes the
        // reader a way to tell a quiet portfolio from a sleeping one.
        expect(screen.getByText('Recently active')).toBeInTheDocument();

        // Scoped to the card: the health table below legitimately lists the same clients.
        const triage = container.querySelector('.card:has(.list-link)');
        const names = [...(triage?.querySelectorAll('.lr-title') ?? [])].map((n) => n.textContent);
        expect(names).toEqual(['Fresh Co', 'Stale Co', 'Silent Co']);
        // A client the rollup has never seen activity for sorts last and says so, rather than
        // being dropped from the list.
        expect(screen.getByText('no activity')).toBeInTheDocument();
    });

    it('draws the management-system mix as a donut, not a column of full bars', () => {
        const { container } = renderDashboard({
            analytics: analytics({
                byStandard: [
                    { label: 'ISO 9001', count: 3, percent: 75 },
                    // One of those three also runs 45001, so activations (5) exceed clients (4).
                    { label: 'ISO 45001', count: 2, percent: 50 },
                ],
            }),
        });

        expect(screen.getByText('Management systems')).toBeInTheDocument();
        expect(container.querySelector('.donut')).toBeInTheDocument();
        // Slices summing past the client count needs saying, or the shares look broken.
        const note = container.querySelector('.donut')?.parentElement?.textContent ?? '';
        expect(note).toContain('counted in each slice');
        expect(note).toContain('5 activations across 4 clients');
    });

    it('renders the status mix as one proportional bar', () => {
        renderDashboard();

        expect(screen.getByText('Account state')).toBeInTheDocument();
        expect(screen.getByText('4 organizations')).toBeInTheDocument();
        expect(screen.getByText('75%')).toBeInTheDocument();
    });

    it('offers actions to start, not the destinations the rail already carries', () => {
        renderDashboard();

        expect(screen.getByText('Add a consultant')).toBeInTheDocument();
        expect(screen.getByText('Add a standard')).toBeInTheDocument();
        // Names the number so the shortcut is worth pressing: 0 provisioning + 1 awaiting + 1 building.
        expect(screen.getByText('Chase 2 onboarding')).toBeInTheDocument();

        // Onboarding a client is the header CTA and the rail CTA; a third copy would be noise.
        expect(screen.queryByText('Onboard a client')).not.toBeInTheDocument();
    });

    it('summarises where clients sit on the onboarding path', () => {
        renderDashboard();

        expect(screen.getByText('Onboarding')).toBeInTheDocument();
        expect(screen.getByText('Awaiting admin')).toBeInTheDocument();
        expect(screen.getByText(/Nothing has been onboarding longer than/i)).toBeInTheDocument();
    });

    it('leads the coverage panel with the clients nobody is assigned to', () => {
        const { container } = renderDashboard();

        expect(screen.getByText('Coverage')).toBeInTheDocument();
        expect(screen.getByText(/1 client has no consultant/i)).toBeInTheDocument();
        // An idle consultant is spare capacity, stated as such rather than shown as "0".
        expect(screen.getByText('Available')).toBeInTheDocument();

        const footers = [...container.querySelectorAll('.kpi-foot')].map(
            (n) => n.textContent ?? '',
        );
        expect(footers.some((text) => text.includes('1 consultant has no clients'))).toBe(true);
    });

    it('hides the coverage panel from a consultant', () => {
        renderDashboard({
            analytics: analytics({ coverage: null }),
            isSuperAdmin: false,
        });

        expect(screen.queryByText('Coverage')).not.toBeInTheDocument();
        // The rest of the page still renders — the grid reflows rather than leaving a hole.
        expect(screen.getByText('Onboarding')).toBeInTheDocument();
    });

    it('shows three consultants at a time and pages past that', async () => {
        const user = userEvent.setup();

        renderDashboard({
            analytics: analytics({
                coverage: {
                    consultants: Array.from({ length: 5 }, (_, index) => ({
                        id: index + 1,
                        name: `Consultant ${index + 1}`,
                        clients: 5 - index,
                        openFindings: 0,
                    })),
                    unassignedClients: 0,
                    busiest: 5,
                },
            }),
        });

        expect(screen.getByText('Consultant 1')).toBeInTheDocument();
        expect(screen.queryByText('Consultant 4')).not.toBeInTheDocument();
        expect(screen.getByText(/Showing/)).toHaveTextContent('Showing 1–3 of 5 consultants');

        await user.click(screen.getByRole('button', { name: 'Next page' }));

        expect(screen.getByText('Consultant 4')).toBeInTheDocument();
        expect(screen.queryByText('Consultant 1')).not.toBeInTheDocument();
    });

    it('caps the activity feed at six events, counted after collapsing', () => {
        const event = (id: number, tenantSlug: string) => ({
            id,
            action: 'visited_dashboard',
            actor: 'QMS Super Admin',
            tenant: `Client ${tenantSlug}`,
            tenantSlug,
            properties: null,
            createdAt: '2026-08-25T10:00:00+00:00',
        });

        const { container } = renderDashboard({
            analytics: analytics({
                // Ten distinct events, plus a run of three identical ones that must count as one.
                activity: [
                    event(1, 'a'),
                    event(2, 'a'),
                    event(3, 'a'),
                    ...Array.from({ length: 9 }, (_, index) => event(10 + index, `c${index}`)),
                ],
            }),
        });

        expect(container.querySelectorAll('.feed-row')).toHaveLength(6);
        // The collapsed run is one of the six, not three of them.
        expect(screen.getByText('×3')).toBeInTheDocument();
    });

    it('collapses a run of identical events in the activity feed', () => {
        const visit = (id: number) => ({
            id,
            action: 'visited_dashboard',
            actor: 'QMS Super Admin',
            tenant: 'Acme Ltd',
            tenantSlug: 'acme',
            properties: null,
            createdAt: '2026-08-25T10:00:00+00:00',
        });

        const { container } = renderDashboard({
            analytics: analytics({
                activity: [
                    visit(1),
                    visit(2),
                    visit(3),
                    {
                        id: 4,
                        action: 'suspended_tenant',
                        actor: 'QMS Super Admin',
                        tenant: 'Acme Ltd',
                        tenantSlug: 'acme',
                        properties: null,
                        createdAt: '2026-08-24T10:00:00+00:00',
                    },
                ],
            }),
        });

        // Three identical visits become one row carrying ×3, so the suspension underneath them
        // is not pushed out of an eight-row feed.
        expect(container.querySelectorAll('.feed-row')).toHaveLength(2);
        expect(screen.getByText('×3')).toBeInTheDocument();
        expect(screen.getByText('suspended')).toBeInTheDocument();
    });
});
