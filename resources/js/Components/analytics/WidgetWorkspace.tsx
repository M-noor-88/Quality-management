import { ChartColumnBig, Plus, SearchX } from 'lucide-react';
import { useMemo, useState } from 'react';

import { ChartWizard } from '@/Components/analytics/ChartWizard';
import { WidgetCard } from '@/Components/analytics/WidgetCard';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { FilterToolbar } from '@/Components/data/FilterToolbar';
import { FilterChipGroup, FilterPanel } from '@/Components/data/FilterPanel';
import type { ChartSource, ChartType, WidgetNode } from '@/types';

interface WidgetWorkspaceProps {
    widgets: WidgetNode[];
    sources: ChartSource[];
}

type TypeFilter = ChartType | 'all';

const TYPES: { value: TypeFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'kpi', label: 'KPI' },
    { value: 'bar', label: 'Bar' },
    { value: 'line', label: 'Line' },
    { value: 'pie', label: 'Pie' },
];

/**
 * The widget builder surface shared by the standalone Analytics page and Wizard Step 5b — the
 * `.card` + `grid-3` of `.widget-card`s from `designs/32_analytics.html`, plus the toolbar that
 * drives it and the 3-step ChartWizard.
 *
 * Search and the chart-type chips are client-side over the widgets already loaded. Mutations
 * redirect back, so the server-rendered widget list stays the source of truth.
 *
 * The primary action lives in this toolbar rather than the page's `page-actions` (where the mockup
 * puts it) because the wizard's open/editing state belongs to this component and both of its
 * callers would otherwise have to own a copy.
 */
export function WidgetWorkspace({ widgets, sources }: WidgetWorkspaceProps) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<WidgetNode | null>(null);
    const [wizardKey, setWizardKey] = useState(0);

    const [query, setQuery] = useState('');
    const [panel, setPanel] = useState(false);
    const [type, setType] = useState<TypeFilter>('all');

    function openWizard(widget: WidgetNode | null) {
        setEditing(widget);
        setWizardKey((key) => key + 1);
        setOpen(true);
    }

    /** Only offer a type chip for a chart type that is actually in the library. */
    const typeOptions = useMemo(() => {
        const present = new Set(widgets.map((one) => one.chartType));

        return TYPES.filter((one) => one.value === 'all' || present.has(one.value));
    }, [widgets]);

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        return widgets.filter((widget) => {
            if (type !== 'all' && widget.chartType !== type) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return `${widget.name} ${widget.sourceLabel}`.toLowerCase().includes(term);
        });
    }, [widgets, query, type]);

    function clearFilters() {
        setQuery('');
        setType('all');
    }

    return (
        <>
            <FilterToolbar
                search={{
                    value: query,
                    onChange: setQuery,
                    placeholder: 'Search widgets by name or source…',
                }}
                filtersOpen={panel}
                onToggleFilters={() => setPanel((isOpen) => !isOpen)}
                activeFilterCount={type === 'all' ? 0 : 1}
            >
                <button
                    type="button"
                    className="btn-add"
                    onClick={() => openWizard(null)}
                    disabled={sources.length === 0}
                >
                    <Plus aria-hidden /> New widget
                </button>
            </FilterToolbar>

            <FilterPanel open={panel} onClear={clearFilters} clearDisabled={type === 'all' && query === ''}>
                <FilterChipGroup<TypeFilter>
                    title="CHART TYPE"
                    value={type}
                    onChange={setType}
                    options={typeOptions}
                />
            </FilterPanel>

            <div className="card">
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <ChartColumnBig />
                            </span>
                            Charts and indicators
                        </div>
                        <div className="subtitle">
                            {rows.length} of {widgets.length} widget{widgets.length === 1 ? '' : 's'} —
                            change any widget&rsquo;s period from its own controls
                        </div>
                    </div>
                </div>
                <div className="card-body">
                    {widgets.length === 0 ? (
                        <EmptyPanel
                            icon={ChartColumnBig}
                            title="No widgets yet"
                            description={
                                sources.length === 0
                                    ? 'Define fields or calculated fields first — a widget charts one of those.'
                                    : 'Turn a field or a calculated field into a chart, for example closed findings per month.'
                            }
                            action={
                                sources.length > 0 ? (
                                    <button
                                        type="button"
                                        className="btn-add"
                                        onClick={() => openWizard(null)}
                                    >
                                        <Plus aria-hidden /> New widget
                                    </button>
                                ) : undefined
                            }
                        />
                    ) : rows.length === 0 ? (
                        <EmptyPanel
                            icon={SearchX}
                            title="No widget matches this filter"
                            description="Try another name or source, or set the chart type back to All."
                            action={
                                <button type="button" className="btn-add" onClick={clearFilters}>
                                    Clear filters
                                </button>
                            }
                        />
                    ) : (
                        <div className="grid-3">
                            {rows.map((widget) => (
                                <WidgetCard key={widget.id} widget={widget} onEdit={openWizard} />
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {open && (
                <ChartWizard
                    key={wizardKey}
                    open={open}
                    onOpenChange={setOpen}
                    sources={sources}
                    widget={editing}
                />
            )}
        </>
    );
}
