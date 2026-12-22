import { Head, router } from '@inertiajs/react';
import axios from 'axios';
import { ChartColumnBig, Info, LayoutGrid, Lock, Plus } from 'lucide-react';
import { lazy, Suspense, useCallback, useEffect, useMemo, useRef, useState } from 'react';

import { DashboardFilter } from '@/Components/dashboards/DashboardFilter';
import { DashboardScopeSwitcher } from '@/Components/dashboards/DashboardScopeSwitcher';
import { WidgetPalette } from '@/Components/dashboards/WidgetPalette';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { Skeleton } from '@/Components/ui/skeleton';
import { AppLayout } from '@/Layouts/AppLayout';
import type {
    DashboardFilterOptions,
    DashboardFilters,
    DashboardPayload,
    DashboardScopeLink,
    ScopeType,
    WidgetNode,
    WidgetPlacement,
} from '@/types';

// react-grid-layout is heavy and only needed here — lazy-load it so it never touches the initial
// route (R-6, Design §11.3).
const DashboardCanvas = lazy(() => import('@/Components/dashboards/DashboardCanvas'));

interface DashboardShowProps {
    dashboard: DashboardPayload;
    filterOptions: DashboardFilterOptions;
    scopeLinks: DashboardScopeLink[];
    canEdit: boolean;
}

/** What each scope level means, in one line — the reader needs to know what they're looking at. */
const SCOPE_BLURB: Record<ScopeType, string> = {
    company: 'Everything in the organization, across every management system and department.',
    management_system:
        'One management system — the activities and findings that belong to this standard.',
    department: 'One department — only the processes, activities and records its people own.',
    process: 'One process and the activities underneath it.',
    activity: 'A single activity and the records entered against it.',
    home: 'Your personal landing board.',
};

/** A stable signature of a placement set, so we skip layout saves that match the server state. */
function signature(placements: WidgetPlacement[]): string {
    return placements
        .map((p) => `${p.widgetId}:${p.x},${p.y},${p.w},${p.h}`)
        .sort()
        .join('|');
}

/**
 * A scope's dashboard — `designs/27_dashboards.html` (archetype D).
 *
 * Every scope carries its own board: the company, each management system, and each department.
 * The switcher's tabs pick the level and its chips pick the board, the unified filter bar applies
 * to every widget at once, and admins/managers get the drag-and-drop builder (read-only for
 * everyone else — gated server-side by DashboardPolicy, R-4).
 *
 * Layout changes are debounced and saved by XHR so the board never reloads mid-drag; adding and
 * removing go through Inertia so the placement set re-renders from the server.
 */
export default function DashboardShow({
    dashboard,
    filterOptions,
    scopeLinks,
    canEdit,
}: DashboardShowProps) {
    const [filters, setFilters] = useState<DashboardFilters>({});
    const [palette, setPalette] = useState(false);

    const serverSignature = useMemo(() => signature(dashboard.placements), [dashboard.placements]);
    const lastSaved = useRef(serverSignature);
    const saveTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

    // Re-baseline whenever the server sends a new placement set (add/remove/navigation), so the
    // resulting onLayoutChange isn't mistaken for a user edit.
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
                    layout: layout.map((p) => ({
                        widget_id: p.widgetId,
                        x: p.x,
                        y: p.y,
                        w: p.w,
                        h: p.h,
                    })),
                });
            }, 600);
        },
        [dashboard.id],
    );

    const addWidget = useCallback(
        (widgetId: number) => {
            router.post(
                `/dashboards/${dashboard.id}/widgets`,
                { widget_id: widgetId },
                { preserveScroll: true },
            );
        },
        [dashboard.id],
    );

    const removeWidget = useCallback(
        (widget: WidgetNode) => {
            router.delete(`/dashboards/${dashboard.id}/widgets/${widget.id}`, {
                preserveScroll: true,
            });
        },
        [dashboard.id],
    );

    const placed = dashboard.placements.length;
    const hasWidgets = placed > 0;

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Dashboards', href: '/dashboards' }, { label: dashboard.name }]}
        >
            <Head title={`${dashboard.name} dashboard`} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Dashboards</div>
                    <div className="page-subtitle">
                        Every scope has its own board. Pick the level, then the board — each one
                        answers a single question about your quality system.
                    </div>
                </div>
                {canEdit && (
                    <div className="page-actions">
                        <button
                            type="button"
                            className={palette ? 'btn-secondary' : 'btn-add'}
                            onClick={() => setPalette((open) => !open)}
                            aria-expanded={palette}
                        >
                            <Plus aria-hidden /> {palette ? 'Done adding' : 'Add widget'}
                        </button>
                    </div>
                )}
            </div>

            <DashboardScopeSwitcher
                links={scopeLinks}
                current={{
                    scopeType: dashboard.scopeType,
                    scopeId: dashboard.scopeId,
                    name: dashboard.name,
                }}
            />

            <DashboardFilter options={filterOptions} filters={filters} onChange={setFilters} />

            {canEdit && palette && (
                <WidgetPalette widgets={dashboard.availableWidgets} onAdd={addWidget} />
            )}

            <div className="card" id="dashboard-board">
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <LayoutGrid />
                            </span>
                            {dashboard.name}
                        </div>
                        <div className="subtitle">
                            {SCOPE_BLURB[dashboard.scopeType]}
                            {hasWidgets &&
                                ` ${placed} widget${placed === 1 ? '' : 's'} on this board.`}
                        </div>
                    </div>
                    {!canEdit && (
                        <span className="status-pill st-info">
                            <span className="dot" aria-hidden />
                            <Lock size={12} aria-hidden /> Read-only
                        </span>
                    )}
                </div>
                <div className="card-body">
                    {!hasWidgets ? (
                        <EmptyPanel
                            icon={ChartColumnBig}
                            title="This board is empty"
                            description={
                                canEdit
                                    ? 'Add a widget from your chart library to start watching this scope.'
                                    : 'Nobody has placed a widget on this board yet. An administrator or a manager can compose it.'
                            }
                            action={
                                canEdit ? (
                                    <button
                                        type="button"
                                        className="btn-add"
                                        onClick={() => setPalette(true)}
                                    >
                                        <Plus aria-hidden /> Add widget
                                    </button>
                                ) : undefined
                            }
                        />
                    ) : (
                        <Suspense fallback={<Skeleton className="h-[400px] w-full" />}>
                            <DashboardCanvas
                                placements={dashboard.placements}
                                widgets={dashboard.widgets}
                                filters={filters}
                                canEdit={canEdit}
                                onLayoutChange={handleLayoutChange}
                                onRemove={removeWidget}
                                onDropWidget={addWidget}
                            />
                        </Suspense>
                    )}
                </div>
            </div>

            <div className="note info" style={{ marginTop: 14 }}>
                <Info aria-hidden />
                <div>
                    A board belongs to its scope, not to you — everyone who can see this scope sees
                    the same layout, which is what lets you and your QMS consultant read the same
                    picture.
                    {canEdit
                        ? ' Your changes save on their own as you drag, drop and resize.'
                        : ' Administrators and managers compose the boards; everyone else reads them.'}
                </div>
            </div>
        </AppLayout>
    );
}
