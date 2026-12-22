import { lazy, Suspense } from 'react';

import { ChartDataTable } from '@/Components/charts/DataTable';
import { KpiCard } from '@/Components/charts/KpiCard';
import { Skeleton } from '@/Components/ui/skeleton';
import type { ChartData } from '@/types';

// Only line/bar/pie need ApexCharts; lazy-load that module so the heavy library is fetched the
// first time such a chart renders, never on the initial route (Arch §10.4, R-6).
const ApexChart = lazy(() => import('@/Components/charts/ApexChart'));

interface ChartRendererProps {
    data: ChartData;
    /** Pixel height, or '100%' to fill the parent (dashboard tiles fit the chart to the grid cell). */
    height?: number | string;
    /** Author-chosen primary colour (resolved `hsl(...)`) for line/bar/pie; KPI/table ignore it. */
    color?: string | null;
}

/**
 * Renders resolved chart data by type (Arch §8.2). KPI and table are light (no chart library);
 * line/bar/pie defer to the lazy ApexChart behind a Suspense skeleton. With `height="100%"` the
 * chart fills its container instead of a fixed 280px, so it fits a dashboard tile without scrolling.
 */
export function ChartRenderer({ data, height = 280, color }: ChartRendererProps) {
    if (data.type === 'kpi') {
        return <KpiCard tiles={data.tiles} format={data.format} />;
    }

    if (data.type === 'table') {
        return (
            <ChartDataTable
                columns={data.columns}
                rows={data.rows}
                format={data.format}
                columnFormats={data.columnFormats}
            />
        );
    }

    const fill = height === '100%';
    const chart = (
        <Suspense fallback={<Skeleton className={fill ? 'h-full w-full' : 'h-[280px] w-full'} />}>
            <ApexChart data={data} height={height} color={color} />
        </Suspense>
    );

    return fill ? <div className="h-full w-full">{chart}</div> : chart;
}

/** Whether a resolved payload has anything to show (drives the empty state). */
export function isChartEmpty(data: ChartData): boolean {
    switch (data.type) {
        case 'kpi':
            return data.tiles.length === 0 || data.tiles.every((tile) => tile.value === null);
        case 'pie':
            return data.values.length === 0;
        case 'table':
            return data.rows.length === 0;
        default:
            return data.categories.length === 0;
    }
}
