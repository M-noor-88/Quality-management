import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { ChartRenderer, isChartEmpty } from '@/Components/charts/ChartRenderer';
import type { ChartData } from '@/types';

// Stub the heavy ApexCharts wrapper so the lazy chart path renders without the real library.
vi.mock('react-apexcharts', () => ({
    default: (props: { type?: string }) => <div data-testid="apex-chart" data-type={props.type} />,
}));

describe('ChartRenderer', () => {
    it('renders a KPI value and period without any chart library', () => {
        const data: ChartData = {
            type: 'kpi',
            format: 'percentage',
            tiles: [{ label: 'Closure Rate', value: 95.5, period: '2026-02' }],
        };
        render(<ChartRenderer data={data} />);

        expect(screen.getByText('95.5%')).toBeInTheDocument();
        expect(screen.getByText('2026-02')).toBeInTheDocument();
    });

    it('renders a KPI tile per source for a multi-source widget', () => {
        const data: ChartData = {
            type: 'kpi',
            format: 'number',
            tiles: [
                { label: 'Closed', value: 8, period: '2026-02' },
                { label: 'Total', value: 12, period: '2026-02' },
            ],
        };
        render(<ChartRenderer data={data} />);

        expect(screen.getByText('Closed')).toBeInTheDocument();
        expect(screen.getByText('Total')).toBeInTheDocument();
        expect(screen.getByText('8')).toBeInTheDocument();
        expect(screen.getByText('12')).toBeInTheDocument();
    });

    it('renders a table with a formatted numeric cell', () => {
        const data: ChartData = {
            type: 'table',
            format: 'number',
            columns: ['Period', 'Closed'],
            rows: [['2026-01', 8]],
        };
        render(<ChartRenderer data={data} />);

        expect(screen.getByText('Closed')).toBeInTheDocument();
        expect(screen.getByText('2026-01')).toBeInTheDocument();
        expect(screen.getByText('8')).toBeInTheDocument();
    });

    it('lazily routes line/bar/pie to the ApexCharts wrapper', async () => {
        const data: ChartData = {
            type: 'bar',
            format: 'number',
            categories: ['2026-01'],
            series: [{ name: 'Closed', data: [8] }],
        };
        render(<ChartRenderer data={data} />);

        const chart = await screen.findByTestId('apex-chart');
        expect(chart).toHaveAttribute('data-type', 'bar');
    });
});

describe('isChartEmpty', () => {
    it('detects emptiness per chart type', () => {
        expect(
            isChartEmpty({
                type: 'kpi',
                format: 'number',
                tiles: [{ label: 'x', value: null, period: null }],
            }),
        ).toBe(true);
        expect(
            isChartEmpty({
                type: 'kpi',
                format: 'number',
                tiles: [{ label: 'x', value: 0, period: '2026-01' }],
            }),
        ).toBe(false);
        expect(isChartEmpty({ type: 'pie', format: 'number', labels: [], values: [] })).toBe(true);
        expect(
            isChartEmpty({ type: 'table', format: 'number', columns: ['Period'], rows: [] }),
        ).toBe(true);
        expect(
            isChartEmpty({
                type: 'line',
                format: 'number',
                categories: [],
                series: [{ name: 'x', data: [] }],
            }),
        ).toBe(true);
        expect(
            isChartEmpty({
                type: 'line',
                format: 'number',
                categories: ['2026-01'],
                series: [{ name: 'x', data: [1] }],
            }),
        ).toBe(false);
    });
});
