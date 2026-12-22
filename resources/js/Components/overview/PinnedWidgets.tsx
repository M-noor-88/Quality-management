import { router } from '@inertiajs/react';
import axios from 'axios';
import { LayoutGrid } from 'lucide-react';
import { lazy, Suspense, useCallback, useEffect, useMemo, useRef } from 'react';

import { EmptyState } from '@/Components/app-shell/EmptyState';
import { WidgetPalette } from '@/Components/dashboards/WidgetPalette';
import { Skeleton } from '@/Components/ui/skeleton';
import type { DashboardPayload, WidgetNode, WidgetPlacement } from '@/types';

// Same lazy canvas as Dashboards/Show — react-grid-layout never touches the initial route (R-6).
const DashboardCanvas = lazy(() => import('@/Components/dashboards/DashboardCanvas'));

interface PinnedWidgetsProps {
    dashboard: DashboardPayload;
    canEdit: boolean;
}

/** A stable signature of a placement set, so we skip layout saves that match the server state. */
function signature(placements: WidgetPlacement[]): string {
    return placements
        .map((p) => `${p.widgetId}:${p.x},${p.y},${p.w},${p.h}`)
        .sort()
        .join('|');
}

/**
 * The pinnable widget strip on the org home — the very same Analytics dashboard engine as
 * Dashboards/Show (palette + lazy drag-and-drop canvas, debounced XHR layout save), bound to the
 * singleton `home` dashboard. No filter bar or scope switcher (the home board is org-wide). Composing
 * is admin/manager (`canEdit`, gated server-side); everyone else gets it read-only.
 */
export function PinnedWidgets({ dashboard, canEdit }: PinnedWidgetsProps) {
    const serverSignature = useMemo(() => signature(dashboard.placements), [dashboard.placements]);
    const lastSaved = useRef(serverSignature);
    const saveTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => {
        lastSaved.current = serverSignature;
    }, [serverSignature]);

    useEffect(
        () => () => {
            if (saveTimer.current) {
                clearTimeout(saveTimer.current);
            }
        },
        [],
    );

    const handleLayoutChange = useCallback(
        (layout: WidgetPlacement[]) => {
            const sig = signature(layout);
            if (sig === lastSaved.current) {
                return;
            }
            lastSaved.current = sig;

            if (saveTimer.current) {
                clearTimeout(saveTimer.current);
            }
            saveTimer.current = setTimeout(() => {
                void axios.put(`/dashboards/${dashboard.id}/layout`, {
                    layout: layout.map((p) => ({ widget_id: p.widgetId, x: p.x, y: p.y, w: p.w, h: p.h })),
                });
            }, 600);
        },
        [dashboard.id],
    );

    const addWidget = useCallback(
        (widgetId: number) => {
            router.post(`/dashboards/${dashboard.id}/widgets`, { widget_id: widgetId }, { preserveScroll: true });
        },
        [dashboard.id],
    );

    const removeWidget = useCallback(
        (widget: WidgetNode) => {
            router.delete(`/dashboards/${dashboard.id}/widgets/${widget.id}`, { preserveScroll: true });
        },
        [dashboard.id],
    );

    const hasWidgets = dashboard.placements.length > 0;

    return (
        <section className="mt-8">
            <h2 className="mb-3 text-sm font-semibold text-foreground">Pinned widgets</h2>

            {canEdit && <WidgetPalette widgets={dashboard.availableWidgets} onAdd={addWidget} />}

            {!hasWidgets ? (
                <EmptyState
                    icon={LayoutGrid}
                    title="No pinned widgets yet"
                    description={
                        canEdit
                            ? 'Pin a widget from the palette above to surface it on your home.'
                            : 'No widgets have been pinned to the home dashboard yet.'
                    }
                />
            ) : (
                <Suspense fallback={<Skeleton className="h-[300px] w-full" />}>
                    <DashboardCanvas
                        placements={dashboard.placements}
                        widgets={dashboard.widgets}
                        filters={{}}
                        canEdit={canEdit}
                        onLayoutChange={handleLayoutChange}
                        onRemove={removeWidget}
                        onDropWidget={addWidget}
                    />
                </Suspense>
            )}
        </section>
    );
}
