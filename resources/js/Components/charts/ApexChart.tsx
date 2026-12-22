import type { ApexOptions } from 'apexcharts';
import ReactApexChart from 'react-apexcharts';

import { baseChartOptions, chartPalette } from '@/lib/chart';
import type { ChartData } from '@/types';

interface ApexChartProps {
    data: Extract<ChartData, { type: 'line' | 'bar' | 'pie' }>;
    /** Pixel height, or '100%' to fill the parent (dashboard tiles size the chart to the grid cell). */
    height?: number | string;
    /** Author-chosen primary colour (resolved `hsl(...)`); leads the palette so it tints the chart. */
    color?: string | null;
}

/** The palette to feed ApexCharts — the chosen colour leads, the brand palette follows for extra series. */
function palette(color?: string | null): string[] {
    return color ? [color, ...chartPalette()] : chartPalette();
}

/**
 * The only module that imports react-apexcharts, so it (and apexcharts) load lazily via the
 * ChartRenderer's React.lazy boundary and never touch the initial route (Arch §10.4, R-6). Renders
 * line/bar/pie themed to the design tokens; an optional author-chosen colour leads the palette.
 */
export default function ApexChart({ data, height = 280, color }: ApexChartProps) {
    if (data.type === 'pie') {
        const options: ApexOptions = {
            ...baseChartOptions(data.format),
            colors: palette(color),
            labels: data.labels,
            legend: { position: 'bottom', fontFamily: 'inherit' },
            // A pie shows parts of a whole, so label each slice with its share % (Feature A: "40% Yes,
            // 60% No"). Apex passes the already-computed percentage to a pie's dataLabels formatter.
            dataLabels: {
                enabled: true,
                formatter: (val: number): string => `${Math.round(Number(val))}%`,
            },
        };

        return <ReactApexChart type="pie" series={data.values} options={options} height={height} />;
    }

    const base = baseChartOptions(data.format);
    const options: ApexOptions = {
        ...base,
        colors: palette(color),
        xaxis: { ...base.xaxis, categories: data.categories },
    };

    if (data.type === 'bar') {
        // A single-series bar would paint every column the same brand colour. `distributed` gives each
        // bar its own colour from the palette, and rounded tops keep it modern (Design §11.4).
        const singleSeries = data.series.length <= 1;
        options.plotOptions = {
            bar: {
                borderRadius: 6,
                borderRadiusApplication: 'end',
                columnWidth: '55%',
                distributed: singleSeries,
            },
        };
        if (singleSeries) {
            // Each bar is its own "series" when distributed, so the legend would just repeat the axis.
            options.legend = { show: false };
        }
        // A value breakdown (single categorical field) labels each bar with its share of the total
        // (Feature A) — the axis still reads counts, the label reads "%".
        if (data.distribution) {
            const total = data.series[0]?.data.reduce<number>((sum, v) => sum + (v ?? 0), 0) ?? 0;
            options.dataLabels = {
                enabled: true,
                formatter: (val: number): string =>
                    total > 0 ? `${Math.round((Number(val) / total) * 100)}%` : '—',
            };
        }
    }

    return (
        <ReactApexChart type={data.type} series={data.series} options={options} height={height} />
    );
}
