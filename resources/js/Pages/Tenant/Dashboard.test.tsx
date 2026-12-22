import { render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import Dashboard from '@/Pages/Tenant/Dashboard';
import type { DashboardPayload, OverviewPayload, WidgetPlacement } from '@/types';

// Stub Inertia, the layout, the (lazy) canvas and the chart renderer so the test focuses on the
// page's composition + capability gating, not the heavy children.
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children }: { children: ReactNode }) => <span>{children}</span>,
    usePage: () => ({
        props: {
            auth: {
                user: {
                    name: 'Dana',
                    roleLabel: 'Administrator',
                    isAdmin: true,
                    permissions: ['view', 'view_dashboard'],
                    departmentIds: [],
                },
            },
        },
    }),
    router: { post: vi.fn(), delete: vi.fn() },
}));
vi.mock('@/Layouts/AppLayout', () => ({
    AppLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));
vi.mock('@/Components/charts/ChartRenderer', () => ({
    ChartRenderer: () => <div data-testid="chart" />,
    isChartEmpty: () => false,
}));
vi.mock('@/Components/dashboards/DashboardCanvas', () => ({
    default: () => <div data-testid="canvas" />,
}));

function overview(partial: Partial<OverviewPayload> = {}): OverviewPayload {
    return {
        kpis: { openFindings: 4, overdueFindings: 2, closedFindings: 6, closureRate: 60, activeActivities: 3 },
        focus: { myOpenFindings: 1, myPendingTasks: 5, myOverdueTasks: 0 },
        schedule: {
            overdue: 1,
            dueSoon: 2,
            onTrack: 3,
            items: [
                {
                    activityId: 5,
                    name: 'Monthly Fire Inspection',
                    department: 'Production',
                    dueOn: '2026-02-20',
                    state: 'overdue',
                },
            ],
        },
        severity: { type: 'pie', format: 'number', labels: ['Major'], values: [2] },
        structure: {
            standards: ['ISO 9001:2015'],
            departments: 5,
            processes: 12,
            activities: 50,
            fields: 56,
            users: 8,
        },
        canViewAnalytics: true,
        ...partial,
    };
}

function pinned(placements: WidgetPlacement[]): DashboardPayload {
    return {
        id: 1,
        scopeType: 'home',
        scopeId: null,
        name: 'Home',
        placements,
        widgets: placements.map((p) => ({
            id: p.widgetId,
            name: `Widget ${p.widgetId}`,
            chartType: 'kpi',
            sources: [],
            sourceLabel: '',
            aggregation: null,
            timeFilter: 'all_time',
            config: {},
        })),
        availableWidgets: [{ id: 9, name: 'Closed KPI', chartType: 'kpi' }],
    };
}

describe('Tenant/Dashboard (org executive home)', () => {
    it('renders the operational KPI strip', () => {
        render(<Dashboard overview={overview()} pinned={null} canEdit={false} />);
        expect(screen.getByText('OPEN FINDINGS')).toBeInTheDocument();
        expect(screen.getByText('CLOSURE RATE')).toBeInTheDocument();
        expect(screen.getAllByText('60%').length).toBeGreaterThan(0);
    });

    it('renders the personal "your work" band', () => {
        render(<Dashboard overview={overview()} pinned={null} canEdit={false} />);
        // Read off the tile itself — a bare "5" would also match the structure card's departments.
        expect(screen.getByText(/tasks in progress/).textContent).toContain('5');
    });

    it('renders the compliance schedule card with overdue activities', () => {
        render(<Dashboard overview={overview()} pinned={null} canEdit={false} />);
        expect(screen.getByText('Compliance schedule')).toBeInTheDocument();
        expect(screen.getByText('Monthly Fire Inspection')).toBeInTheDocument();
        // "Overdue" appears both as the count-tile label and the item badge.
        expect(screen.getAllByText('Overdue').length).toBeGreaterThan(0);
    });

    it('hides the compliance schedule card when nothing is scheduled', () => {
        render(
            <Dashboard
                overview={overview({ schedule: { overdue: 0, dueSoon: 0, onTrack: 0, items: [] } })}
                pinned={null}
                canEdit={false}
            />,
        );
        expect(screen.queryByText('Compliance schedule')).not.toBeInTheDocument();
    });

    it('renders the severity breakdown as bars, and no other chart', () => {
        render(<Dashboard overview={overview()} pinned={null} canEdit={false} />);
        expect(screen.getByText('Open findings by severity')).toBeInTheDocument();
        expect(screen.getByText('Major')).toBeInTheDocument();
        // The trend and per-standard charts moved to Analytics; nothing renders a chart here.
        expect(screen.queryByTestId('chart')).not.toBeInTheDocument();
    });

    it('states the major-finding SLA only when a major finding is open', () => {
        const { unmount } = render(<Dashboard overview={overview()} pinned={null} canEdit={false} />);
        expect(screen.getByText(/30 days after it is raised/)).toBeInTheDocument();
        unmount();

        render(
            <Dashboard
                overview={overview({ severity: { type: 'pie', format: 'number', labels: ['Minor'], values: [1] } })}
                pinned={null}
                canEdit={false}
            />,
        );
        expect(screen.queryByText(/30 days after it is raised/)).not.toBeInTheDocument();
    });

    it('states the size of the quality system', () => {
        render(<Dashboard overview={overview()} pinned={null} canEdit={false} />);
        expect(screen.getByText('Your quality system')).toBeInTheDocument();
        expect(screen.getByText('ISO 9001:2015')).toBeInTheDocument();
        expect(screen.getByText('12')).toBeInTheDocument(); // processes
        expect(screen.getByText('56')).toBeInTheDocument(); // fields
    });

    it('says the system is unbuilt rather than showing six zeros', () => {
        render(
            <Dashboard
                overview={overview({
                    structure: {
                        standards: [],
                        departments: 0,
                        processes: 0,
                        activities: 0,
                        fields: 0,
                        users: 0,
                    },
                })}
                pinned={null}
                canEdit={false}
            />,
        );
        expect(screen.getByText(/Nothing is built here yet/)).toBeInTheDocument();
        expect(screen.queryByText('Departments')).not.toBeInTheDocument();
    });

    it('hides the severity card + pinned strip for users without view_dashboard', () => {
        render(
            <Dashboard
                overview={overview({ canViewAnalytics: false, severity: null })}
                pinned={null}
                canEdit={false}
            />,
        );
        expect(screen.queryByText('Open findings by severity')).not.toBeInTheDocument();
        expect(screen.queryByTestId('canvas')).not.toBeInTheDocument();
        // KPIs still render.
        expect(screen.getByText('OPEN FINDINGS')).toBeInTheDocument();
    });

    it('shows the empty pinned state when nothing is pinned', () => {
        render(<Dashboard overview={overview()} pinned={pinned([])} canEdit={false} />);
        expect(screen.getByText(/No pinned widgets yet/i)).toBeInTheDocument();
    });

    it('renders the pinned canvas when widgets are pinned', async () => {
        render(
            <Dashboard
                overview={overview()}
                pinned={pinned([{ widgetId: 7, x: 0, y: 0, w: 6, h: 4 }])}
                canEdit={false}
            />,
        );
        expect(await screen.findByTestId('canvas')).toBeInTheDocument();
    });

    it('shows the widget palette only to editors', () => {
        const { unmount } = render(<Dashboard overview={overview()} pinned={pinned([])} canEdit />);
        expect(screen.getByLabelText('Add Closed KPI to this board')).toBeInTheDocument();
        unmount();

        render(<Dashboard overview={overview()} pinned={pinned([])} canEdit={false} />);
        expect(screen.queryByLabelText('Add Closed KPI to this board')).not.toBeInTheDocument();
    });
});
