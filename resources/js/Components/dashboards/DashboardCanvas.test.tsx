import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import DashboardCanvas from '@/Components/dashboards/DashboardCanvas';
import type { WidgetNode, WidgetPlacement } from '@/types';

// Stub react-grid-layout so jsdom needs no ResizeObserver / real grid; just render the children.
vi.mock('react-grid-layout', () => ({
    GridLayout: ({ children }: { children: ReactNode }) => <div data-testid="grid">{children}</div>,
    useContainerWidth: () => ({
        width: 1000,
        containerRef: { current: null },
        mounted: true,
        measure: () => {},
    }),
}));

// Stub the data hook so tiles render without axios — one populated KPI.
vi.mock('@/hooks/useChartData', () => ({
    useChartData: () => ({
        data: { type: 'kpi', format: 'number', tiles: [{ label: 'Closed', value: 8, period: '2026-01' }] },
        loading: false,
        error: false,
        reload: vi.fn(),
    }),
}));

const WIDGETS: WidgetNode[] = [
    { id: 1, name: 'Closed KPI', chartType: 'kpi', sources: [], sourceLabel: 'Closed', aggregation: null, timeFilter: 'all_time', config: {} },
    { id: 2, name: 'Total KPI', chartType: 'kpi', sources: [], sourceLabel: 'Total', aggregation: null, timeFilter: 'all_time', config: {} },
];

const PLACEMENTS: WidgetPlacement[] = [
    { widgetId: 1, x: 0, y: 0, w: 6, h: 4 },
    { widgetId: 2, x: 6, y: 0, w: 6, h: 4 },
];

function renderCanvas(canEdit: boolean, onRemove = vi.fn()) {
    render(
        <DashboardCanvas
            placements={PLACEMENTS}
            widgets={WIDGETS}
            filters={{}}
            canEdit={canEdit}
            onLayoutChange={vi.fn()}
            onRemove={onRemove}
            onDropWidget={vi.fn()}
        />,
    );
    return onRemove;
}

describe('DashboardCanvas', () => {
    it('renders a tile per placement', () => {
        renderCanvas(false);
        expect(screen.getByText('Closed KPI')).toBeInTheDocument();
        expect(screen.getByText('Total KPI')).toBeInTheDocument();
    });

    it('shows drag + remove handles only when editable (R-4 read-only otherwise)', () => {
        renderCanvas(false);
        expect(screen.queryByLabelText(/^Remove .* from this board$/)).not.toBeInTheDocument();
        expect(screen.queryByLabelText(/^Drag .* to move it$/)).not.toBeInTheDocument();
    });

    it('exposes a remove + drag handle per tile when editable', () => {
        renderCanvas(true);
        expect(screen.getAllByLabelText(/^Remove .* from this board$/)).toHaveLength(2);
        expect(screen.getAllByLabelText(/^Drag .* to move it$/)).toHaveLength(2);
    });

    it('calls onRemove with the widget when a tile is removed', () => {
        const onRemove = renderCanvas(true);
        fireEvent.click(screen.getByLabelText('Remove Closed KPI from this board'));
        expect(onRemove).toHaveBeenCalledWith(WIDGETS[0]);
    });

    it('skips a placement whose widget is missing', () => {
        render(
            <DashboardCanvas
                placements={[{ widgetId: 99, x: 0, y: 0, w: 6, h: 4 }]}
                widgets={WIDGETS}
                filters={{}}
                canEdit={false}
                onLayoutChange={vi.fn()}
                onRemove={vi.fn()}
                onDropWidget={vi.fn()}
            />,
        );
        expect(screen.queryByText('Closed KPI')).not.toBeInTheDocument();
    });
});
