import { Head, Link } from '@inertiajs/react';
import { ChartColumnBig, Database, Info, LayoutGrid, Sigma, Workflow } from 'lucide-react';
import { useMemo } from 'react';

import { WidgetWorkspace } from '@/Components/analytics/WidgetWorkspace';
import { KpiCard } from '@/Components/data/KpiCard';
import { AppLayout } from '@/Layouts/AppLayout';
import type { ChartSource, WidgetNode } from '@/types';

interface AnalyticsIndexProps {
    widgets: WidgetNode[];
    sources: ChartSource[];
}

/**
 * Widgets & Charts — `designs/32_analytics.html`: the chart library built on your own fields and
 * formulas, admin-only.
 *
 * The mockup's KPI strip counts records and boards; this page receives neither, so the strip
 * reports what it can actually see — the library size, the source catalog split into raw fields
 * and calculated ones, and how many activities those sources come from.
 */
export default function AnalyticsIndex({ widgets, sources }: AnalyticsIndexProps) {
    const kpis = useMemo(
        () => ({
            calculated: sources.filter((one) => one.kind === 'calculated_field').length,
            activities: new Set(sources.map((one) => one.activityId)).size,
        }),
        [sources],
    );

    return (
        <AppLayout breadcrumbs={[{ label: 'Settings' }, { label: 'Analytics' }]}>
            <Head title="Widgets & Charts" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Widgets &amp; charts</div>
                    <div className="page-subtitle">
                        Your chart library, built on the fields and formulas in your own structure.
                        Every widget refreshes as new records are entered.
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="toolbar-btn" href="/dashboards">
                        <LayoutGrid aria-hidden /> Dashboards
                    </Link>
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="WIDGETS"
                    value={widgets.length}
                    sub="Charts in your library"
                    icon={ChartColumnBig}
                    tone="primary"
                    modifier="highlight"
                />
                <KpiCard
                    label="SOURCES"
                    value={sources.length}
                    sub="Fields and formulas a chart can read"
                    icon={Database}
                    tone="info"
                />
                <KpiCard
                    label="CALCULATED"
                    value={kpis.calculated}
                    sub="Formula results, not typed-in values"
                    icon={Sigma}
                    tone="success"
                />
                <KpiCard
                    label="ACTIVITIES"
                    value={kpis.activities}
                    sub="Activities those sources belong to"
                    icon={Workflow}
                    tone="warn"
                />
            </div>

            <WidgetWorkspace widgets={widgets} sources={sources} />

            <div className="note info" style={{ marginTop: 14 }}>
                <Info aria-hidden />
                <div>
                    A widget is a definition, not a copy of your data — it reads live from the records
                    entered against its source, so it is never stale. Building one here does not put it
                    on a board; place it on the dashboard for the scope you want to watch.
                </div>
            </div>
        </AppLayout>
    );
}
