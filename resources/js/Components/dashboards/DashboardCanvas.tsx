import { GridLayout, useContainerWidth, type Layout, type LayoutItem } from 'react-grid-layout';
import { useMemo, useState } from 'react';

import 'react-grid-layout/css/styles.css';

import { DashboardWidgetTile } from '@/Components/dashboards/DashboardWidgetTile';
import { cn } from '@/lib/utils';
import type { DashboardFilters, WidgetNode, WidgetPlacement } from '@/types';

interface DashboardCanvasProps {
    placements: WidgetPlacement[];
    widgets: WidgetNode[];
    filters: DashboardFilters;
    canEdit: boolean;
    onLayoutChange: (layout: WidgetPlacement[]) => void;
    onRemove: (widget: WidgetNode) => void;
    onDropWidget: (widgetId: number) => void;
}

/**
 * The drag-and-drop dashboard grid (react-grid-layout v2, lazy-loaded so the library stays off the
 * initial route — R-6, Design §11.3). Editable for admin/manager: tiles drag by their handle,
 * resize on hover, and palette widgets drop in; a faint grid shows only while interacting. For
 * viewers it renders the same tiles, static and read-only (drag/resize/drop disabled). Layout
 * changes bubble up to be debounced and saved by the page.
 */
export default function DashboardCanvas({
    placements,
    widgets,
    filters,
    canEdit,
    onLayoutChange,
    onRemove,
    onDropWidget,
}: DashboardCanvasProps) {
    const [interacting, setInteracting] = useState(false);
    const { width, containerRef } = useContainerWidth();

    const byId = useMemo(() => new Map(widgets.map((w) => [w.id, w])), [widgets]);
    const tiles = useMemo(() => placements.filter((p) => byId.has(p.widgetId)), [placements, byId]);

    const layout: Layout = tiles.map((p) => ({
        i: String(p.widgetId),
        x: p.x,
        y: p.y,
        w: p.w,
        h: p.h,
        minW: 2,
        minH: 2,
    }));

    function handleLayoutChange(next: Layout): void {
        onLayoutChange(
            next.map((l) => ({ widgetId: Number(l.i), x: l.x, y: l.y, w: l.w, h: l.h })),
        );
    }

    function handleDrop(_layout: Layout, _item: LayoutItem | undefined, event: Event): void {
        setInteracting(false);
        const raw = (event as DragEvent).dataTransfer?.getData('text/plain');
        const widgetId = raw ? Number(raw) : Number.NaN;
        if (!Number.isNaN(widgetId)) {
            onDropWidget(widgetId);
        }
    }

    return (
        <div
            ref={containerRef}
            className={cn('min-h-[200px]', interacting && 'dashboard-canvas--interacting')}
        >
            <GridLayout
                width={width}
                layout={layout}
                gridConfig={{ cols: 12, rowHeight: 64, margin: [24, 24] }}
                dragConfig={{ enabled: canEdit, handle: '.dashboard-drag-handle' }}
                resizeConfig={{ enabled: canEdit }}
                dropConfig={{ enabled: canEdit, defaultItem: { w: 6, h: 4 } }}
                droppingItem={{ i: '__dropping__', x: 0, y: 0, w: 6, h: 4 }}
                onDrop={handleDrop}
                onLayoutChange={handleLayoutChange}
                onDragStart={() => setInteracting(true)}
                onDragStop={() => setInteracting(false)}
                onResizeStart={() => setInteracting(true)}
                onResizeStop={() => setInteracting(false)}
            >
                {tiles.map((p) => (
                    <div key={String(p.widgetId)}>
                        <DashboardWidgetTile
                            widget={byId.get(p.widgetId) as WidgetNode}
                            filters={filters}
                            canEdit={canEdit}
                            onRemove={onRemove}
                        />
                    </div>
                ))}
            </GridLayout>
        </div>
    );
}
