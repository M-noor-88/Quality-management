import type { ApexOptions } from 'apexcharts';

import type { ChartData, ChartType, OutputType } from '@/types';

/**
 * Chart theming + helpers (Design §11.4). ApexCharts needs explicit colour strings (it can't read
 * Tailwind classes), so we resolve the design tokens (`--chart-1..6`, borders, muted text) at
 * runtime and hand ApexCharts the resolved value — which means charts re-theme for free when the
 * palette switcher rewrites `<html data-palette>`. In a non-DOM environment (tests/SSR) the
 * hard-coded fallbacks (the same token values) apply.
 *
 * The tokens are literal colours, not HSL triplets: `--chart-1` and `--chart-2` follow the active
 * palette's accent/primary, the rest are fixed categoricals so a series colour never changes
 * meaning when the palette does.
 */

interface TokenFallback {
    name: string;
    fallback: string;
}

const CHART_TOKENS: TokenFallback[] = [
    { name: '--chart-1', fallback: '#f36f16' }, // orange (brand accent)
    { name: '--chart-2', fallback: '#1b294b' }, // navy (brand primary)
    { name: '--chart-3', fallback: '#10b981' }, // green
    { name: '--chart-4', fallback: '#7c3aed' }, // violet
    { name: '--chart-5', fallback: '#0e7490' }, // teal
    { name: '--chart-6', fallback: '#dc2626' }, // red
];

const BORDER_TOKEN: TokenFallback = { name: '--line-soft', fallback: '#d5dde8' };
const MUTED_TOKEN: TokenFallback = { name: '--muted', fallback: '#5f6e88' };

function token({ name, fallback }: TokenFallback): string {
    if (typeof window === 'undefined' || typeof window.getComputedStyle !== 'function') {
        return fallback;
    }
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();

    return value === '' ? fallback : value;
}

/** The chart palette as ApexCharts color strings, in token order (brand colors lead). */
export function chartPalette(): string[] {
    return CHART_TOKENS.map(token);
}

/**
 * Selectable chart colours — the brand palette tokens offered as named swatches in the chart wizard.
 * The stored value is the token key (e.g. `chart-1`); `null`/absent means "use the default palette".
 */
export const CHART_COLOR_OPTIONS: { key: string; label: string }[] = [
    { key: 'chart-1', label: 'Orange' },
    { key: 'chart-2', label: 'Navy' },
    { key: 'chart-3', label: 'Green' },
    { key: 'chart-4', label: 'Violet' },
    { key: 'chart-5', label: 'Cyan' },
    { key: 'chart-6', label: 'Red' },
];

/** Resolve a saved colour key (e.g. `chart-1`) to a literal ApexCharts colour string, or null. */
export function chartColor(key: string | null | undefined): string | null {
    if (!key) {
        return null;
    }
    const match = CHART_TOKENS.find((t) => t.name === `--${key}`);

    return match ? token(match) : null;
}

/** Format a chart value for axes / tooltips / KPI cards per its output type (null → em dash). */
export function formatChartValue(value: number | null, format: OutputType): string {
    if (value === null || Number.isNaN(value)) {
        return '—';
    }

    switch (format) {
        case 'percentage':
            return `${new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(value)}%`;
        case 'currency':
            return new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(value);
        default:
            return new Intl.NumberFormat('en-US', { maximumFractionDigits: 4 }).format(value);
    }
}

/**
 * Shared ApexCharts options themed to the design tokens — clean lines, light grid, Inter font, no
 * 3D/gradients (Design §11.4). Per-chart options merge on top of this.
 */
export function baseChartOptions(format: OutputType): ApexOptions {
    const muted = token(MUTED_TOKEN);
    const axisLabels = { style: { colors: muted, fontFamily: 'inherit', fontSize: '12px' } };

    return {
        chart: {
            fontFamily: 'var(--font-body)',
            toolbar: { show: false },
            zoom: { enabled: false },
        },
        colors: chartPalette(),
        dataLabels: { enabled: false },
        grid: { borderColor: token(BORDER_TOKEN), strokeDashArray: 4 },
        legend: { fontFamily: 'inherit', labels: { colors: muted } },
        stroke: { curve: 'smooth', width: 2 },
        tooltip: {
            y: { formatter: (value: number): string => formatChartValue(value ?? null, format) },
        },
        xaxis: {
            axisBorder: { color: token(BORDER_TOKEN) },
            axisTicks: { color: token(BORDER_TOKEN) },
            labels: axisLabels,
        },
        yaxis: {
            labels: {
                ...axisLabels,
                formatter: (value: number): string => formatChartValue(value ?? null, format),
            },
        },
    };
}

/**
 * Deterministic sample data for the chart wizard's live preview — shows the shape of a chart while
 * the author configures it, before any widget is saved (no server round-trip). When the author has
 * picked sources, `labels` reflects them (one series/slice/column/tile each), so the preview mirrors
 * a multi-source widget.
 */
export function mockChartData(
    type: ChartType,
    format: OutputType,
    labels: string[] = ['Sample'],
    distribution = false,
): ChartData {
    const categories = ['2026-01', '2026-02', '2026-03', '2026-04'];
    const sample = [12, 18, 9, 22];
    const names = labels.length > 0 ? labels : ['Sample'];

    // A value-breakdown preview (single categorical source): each label is a distinct value with a
    // count and its share — mirrors what the resolver returns for a Pie/Bar/Table of a choice field.
    if (distribution && (type === 'pie' || type === 'bar' || type === 'table')) {
        const counts = names.map((_, i) => sample[i % sample.length]);
        const total = counts.reduce((sum, v) => sum + v, 0);

        if (type === 'pie') {
            return { type: 'pie', format, labels: names, values: counts, distribution: true };
        }
        if (type === 'bar') {
            return {
                type: 'bar',
                format,
                distribution: true,
                categories: names,
                series: [{ name: 'Records', data: counts }],
            };
        }
        return {
            type: 'table',
            format,
            columns: ['Value', 'Count', 'Share'],
            columnFormats: ['number', 'number', 'percentage'],
            rows: names.map((name, i) => [
                name,
                counts[i],
                total > 0 ? Math.round((counts[i] / total) * 1000) / 10 : 0,
            ]),
        };
    }

    switch (type) {
        case 'kpi':
            return {
                type: 'kpi',
                format,
                tiles: names.map((label, i) => ({
                    label,
                    value: sample[i % sample.length],
                    period: '2026-04',
                })),
            };
        case 'pie':
            return {
                type: 'pie',
                format,
                labels: names,
                values: names.map((_, i) => sample[i % sample.length]),
            };
        case 'table':
            return {
                type: 'table',
                format,
                columns: ['Period', ...names],
                rows: categories.map((c, i) => [
                    c,
                    ...names.map((_, j) => sample[(i + j) % sample.length]),
                ]),
            };
        default:
            return {
                type,
                format,
                categories,
                series: names.map((name, j) => ({
                    name,
                    data: sample.map((v, i) => v + (i + j) * 2),
                })),
            };
    }
}
