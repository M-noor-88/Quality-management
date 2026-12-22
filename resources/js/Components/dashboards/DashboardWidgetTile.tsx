import { GripVertical, RefreshCw, X } from 'lucide-react';

import { ChartRenderer, isChartEmpty } from '@/Components/charts/ChartRenderer';
import { Skeleton } from '@/Components/ui/skeleton';
import { useChartData } from '@/hooks/useChartData';
import { chartColor } from '@/lib/chart';
import type { DashboardFilters, WidgetNode } from '@/types';

interface DashboardWidgetTileProps {
    widget: WidgetNode;
    /** Dashboard-level filters (date range + department + management system) applied to the fetch. */
    filters: DashboardFilters;
    /** Admin/manager: drag handle + remove are shown. Viewers get a static, read-only tile (R-4). */
    canEdit: boolean;
    onRemove: (widget: WidgetNode) => void;
}

/**
 * One widget on a dashboard, filling its grid cell — the design system's `.widget-card`.
 *
 * It fetches its own data lazily through the (server-cached) ChartData endpoint with the board
 * filters folded in, and handles all four states (Design §12). When editable it shows a drag handle
 * — the only grab target, so the chart underneath stays interactive — and a remove button; viewers
 * see neither, matching the server-side gate rather than duplicating it.
 */
export function DashboardWidgetTile({ widget, filters, canEdit, onRemove }: DashboardWidgetTileProps) {
    const { data, loading, error, reload } = useChartData(widget.id, {
        timeFilter: widget.timeFilter,
        from: filters.from,
        to: filters.to,
        departmentId: filters.departmentId,
        managementSystemId: filters.managementSystemId,
    });

    // The author's saved chart colour (config.color) → a resolved colour for the renderer.
    const color = chartColor(typeof widget.config?.color === 'string' ? widget.config.color : null);

    return (
        <div className="widget-card flex h-full flex-col overflow-hidden">
            <div className="w-head">
                <div className="flex min-w-0 items-start gap-1.5">
                    {canEdit && (
                        <button
                            type="button"
                            aria-label={`Drag ${widget.name} to move it`}
                            className="dashboard-drag-handle"
                            style={{
                                cursor: 'move',
                                color: 'var(--muted)',
                                background: 'none',
                                border: 'none',
                                padding: 0,
                                marginTop: 2,
                            }}
                        >
                            <GripVertical size={15} aria-hidden />
                        </button>
                    )}
                    <div className="min-w-0">
                        <div className="w-name truncate">{widget.name}</div>
                        <div className="w-src truncate">{widget.sourceLabel}</div>
                    </div>
                </div>
                {canEdit && (
                    <button
                        type="button"
                        className="row-menu-btn"
                        title={`Remove ${widget.name} from this board`}
                        aria-label={`Remove ${widget.name} from this board`}
                        onMouseDown={(e) => e.stopPropagation()}
                        onClick={() => onRemove(widget)}
                    >
                        <X aria-hidden />
                    </button>
                )}
            </div>

            <div className="min-h-0 flex-1 overflow-hidden">
                {loading && <Skeleton className="h-full w-full" />}

                {!loading && error && (
                    <div className="flex h-full flex-col items-center justify-center gap-3 text-center">
                        <p style={{ fontSize: 12.5, color: 'var(--muted)' }}>
                            This widget&rsquo;s data couldn&rsquo;t be loaded.
                        </p>
                        <button type="button" className="btn-secondary" onClick={reload}>
                            <RefreshCw aria-hidden /> Retry
                        </button>
                    </div>
                )}

                {!loading && !error && data && isChartEmpty(data) && (
                    <div
                        className="flex h-full items-center justify-center px-4 text-center"
                        style={{ fontSize: 12.5, color: 'var(--muted)' }}
                    >
                        No data yet — no records match the current filters.
                    </div>
                )}

                {!loading && !error && data && !isChartEmpty(data) && (
                    <ChartRenderer data={data} height="100%" color={color} />
                )}
            </div>
        </div>
    );
}
