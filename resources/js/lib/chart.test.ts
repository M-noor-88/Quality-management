import { describe, expect, it } from 'vitest';

import { chartPalette, formatChartValue, mockChartData } from '@/lib/chart';

describe('formatChartValue', () => {
    it('renders an em dash for null / NaN', () => {
        expect(formatChartValue(null, 'number')).toBe('—');
        expect(formatChartValue(Number.NaN, 'number')).toBe('—');
    });

    it('formats numbers, percentages and currency distinctly', () => {
        expect(formatChartValue(1234.5, 'number')).toBe('1,234.5');
        expect(formatChartValue(95.5, 'percentage')).toBe('95.5%');
        expect(formatChartValue(1000, 'currency')).toBe('1,000.00');
    });
});

describe('chartPalette', () => {
    it('returns six literal colours (token fallbacks under jsdom)', () => {
        const palette = chartPalette();
        expect(palette).toHaveLength(6);
        // The design tokens are literal colours, not HSL triplets — wrapping these in
        // `hsl(...)` would produce an invalid colour and silently blank every chart.
        palette.forEach((color) => expect(color).toMatch(/^#[0-9a-f]{6}$/i));
        // Brand colors lead (orange then navy) — mirrors --chart-1/--chart-2.
        expect(palette[0]).toBe('#f36f16');
        expect(palette[1]).toBe('#1b294b');
    });
});

describe('mockChartData', () => {
    it('shapes preview data per chart type', () => {
        const kpi = mockChartData('kpi', 'number');
        expect(kpi.type).toBe('kpi');
        if (kpi.type === 'kpi') {
            expect(kpi.tiles).toHaveLength(1);
            expect(typeof kpi.tiles[0].value).toBe('number');
        }

        const bar = mockChartData('bar', 'number');
        expect(bar.type).toBe('bar');
        if (bar.type === 'bar') {
            expect(bar.categories).toHaveLength(4);
            expect(bar.series[0].data).toHaveLength(4);
        }

        const pie = mockChartData('pie', 'number');
        if (pie.type === 'pie') {
            expect(pie.labels.length).toBe(pie.values.length);
        }

        const table = mockChartData('table', 'percentage');
        if (table.type === 'table') {
            expect(table.columns).toEqual(['Period', 'Sample']);
            expect(table.rows).toHaveLength(4);
        }
    });

    it('reflects the chosen sources — one series/column/tile each', () => {
        const labels = ['Closed', 'Total'];

        const bar = mockChartData('bar', 'number', labels);
        if (bar.type === 'bar') {
            expect(bar.series.map((s) => s.name)).toEqual(labels);
        }

        const kpi = mockChartData('kpi', 'number', labels);
        if (kpi.type === 'kpi') {
            expect(kpi.tiles).toHaveLength(2);
        }

        const table = mockChartData('table', 'number', labels);
        if (table.type === 'table') {
            expect(table.columns).toEqual(['Period', 'Closed', 'Total']);
        }
    });
});
