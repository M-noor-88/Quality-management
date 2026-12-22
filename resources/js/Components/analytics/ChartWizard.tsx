import { router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    BarChart3,
    Gauge,
    Info,
    LineChart,
    PieChart,
    Table,
    type LucideIcon,
} from 'lucide-react';
import { useLayoutEffect } from 'react';

import { ChartRenderer } from '@/Components/charts/ChartRenderer';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { CHART_COLOR_OPTIONS, chartColor, mockChartData } from '@/lib/chart';
import { cn } from '@/lib/utils';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/Components/ui/sheet';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { useChartWizardStore, widgetSeed } from '@/stores/chartWizardStore';
import type {
    AggregationType,
    ChartSource,
    ChartType,
    OutputType,
    TimeFilter,
    WidgetNode,
} from '@/types';

interface ChartWizardProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    sources: ChartSource[];
    /** The widget being edited, or null to create one. */
    widget?: WidgetNode | null;
}

const CHART_TYPES: { value: ChartType; label: string; icon: LucideIcon }[] = [
    { value: 'kpi', label: 'KPI', icon: Gauge },
    { value: 'line', label: 'Line', icon: LineChart },
    { value: 'bar', label: 'Bar', icon: BarChart3 },
    { value: 'pie', label: 'Pie', icon: PieChart },
    { value: 'table', label: 'Table', icon: Table },
];

const NUMERIC_AGGREGATIONS: { value: AggregationType; label: string }[] = [
    { value: 'sum', label: 'Sum' },
    { value: 'avg', label: 'Average' },
    { value: 'min', label: 'Minimum' },
    { value: 'max', label: 'Maximum' },
    { value: 'count', label: 'Count' },
];

const TIME_FILTERS: { value: TimeFilter; label: string }[] = [
    { value: 'all_time', label: 'All time (per period)' },
    { value: 'monthly', label: 'Monthly' },
    { value: 'quarterly', label: 'Quarterly' },
    { value: 'yearly', label: 'Yearly' },
];

/**
 * One-line explanation of each aggregation, shown live under the selector. Aggregation folds the
 * many values in each time-grouping bucket into one (ChartDataResolver): Sum/Average/Min/Max apply
 * to numeric fields, Count works for any field. "Default" picks Sum for numbers, Count for the rest.
 */
const AGGREGATION_HINTS: Record<AggregationType | 'default', string> = {
    default: 'Sensible default — Sum for number fields, Count for text/choice fields.',
    sum: 'Adds up all values in each period.',
    avg: 'Mean of the values in each period (ignores how many records).',
    count: 'Counts how many records in each period (ignores the value).',
    min: 'The smallest value in each period.',
    max: 'The largest value in each period.',
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-card px-3 py-1 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background';

/**
 * A one-line explanation of how a single raw-field source will render, shown on the configure step so
 * the author isn't surprised: a choice/Yes-No/text field breaks down by value on Pie/Bar/Table; a File
 * field (or one requiring evidence) shows download links in a Table. Returns null for numeric or
 * multi-source widgets — the normal aggregation path speaks for itself.
 */
function fieldSourceHint(
    source: ChartSource | null,
    chartType: ChartType,
    isLinkTable: boolean,
): string | null {
    if (source === null) {
        return null;
    }
    if (isLinkTable) {
        return 'Each record’s file/evidence is shown as a download link.';
    }
    if (source.fieldType === 'file') {
        return 'File fields show as download links — set the chart type to Table to see them.';
    }
    if (source.isCategorical) {
        if (['pie', 'bar', 'table'].includes(chartType)) {
            const shape = chartType === 'table' ? 'row' : chartType === 'pie' ? 'slice' : 'bar';
            return `“${source.label}” is broken down by value — each answer becomes a ${shape} with its share (%).`;
        }
        return `Line and KPI count records over time. Pick Pie, Bar or Table to break “${source.label}” down by value.`;
    }
    return null;
}

/**
 * The 3-step chart wizard (Design §11.4) in a side drawer: type → source(s) → aggregation/config,
 * with a live MOCK preview reflecting the chosen sources (no server round-trip). A widget can chart
 * one OR MORE sources — each becomes a series/slice/column/tile. The time grouping set here is only
 * the default; viewers re-group on the card. Submits through the Inertia router.
 */
export function ChartWizard({ open, onOpenChange, sources, widget = null }: ChartWizardProps) {
    const state = useChartWizardStore();
    const { reset } = state;

    useLayoutEffect(() => {
        reset(widgetSeed(widget));
    }, [widget, reset]);

    const selected = state.sources
        .map((s) => sources.find((o) => o.id === s.id && o.kind === s.kind))
        .filter((o): o is ChartSource => o !== undefined);
    const format: OutputType = selected[0]?.outputType ?? 'number';
    const allNumeric = selected.every((s) => s.isNumeric);
    const aggregations = allNumeric
        ? NUMERIC_AGGREGATIONS
        : NUMERIC_AGGREGATIONS.filter((a) => a.value === 'count');

    // A single raw field gets special, self-explaining handling (Features A + B): a choice/Yes-No/text
    // field breaks down by value (Pie/Bar/Table); a File field (or one that requires evidence) surfaces
    // download links in a Table. Aggregation doesn't apply to those, so we swap the selector for a note.
    const soleField = selected.length === 1 && selected[0].kind === 'field' ? selected[0] : null;
    const isFileField = soleField?.fieldType === 'file';
    const isLinkTable = state.chartType === 'table' && (isFileField || soleField?.hasFiles === true);
    const isBreakdownChart = ['pie', 'bar', 'table'].includes(state.chartType);
    const showAggregation = !(soleField && (soleField.isCategorical || isFileField || isLinkTable));
    const modeLabel = showAggregation
        ? null
        : isFileField || isLinkTable
          ? 'Download links'
          : isBreakdownChart
            ? 'Value breakdown'
            : 'Record count';
    const sourceHint = fieldSourceHint(soleField, state.chartType, isLinkTable);
    const previewDistribution =
        soleField?.isCategorical === true && isBreakdownChart && !isLinkTable;
    const previewLabels = previewDistribution
        ? soleField?.fieldType === 'boolean'
            ? ['Yes', 'No']
            : ['Category A', 'Category B', 'Category C']
        : selected.length > 0
          ? selected.map((s) => s.label)
          : ['Sample'];

    function submit() {
        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onOpenChange(false),
        };

        if (widget) {
            router.put(`/analytics/widgets/${widget.id}`, state.payload(), options);
        } else {
            router.post('/analytics/widgets', state.payload(), options);
        }
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className="w-full overflow-y-auto sm:max-w-3xl">
                <SheetHeader>
                    <SheetTitle>{widget ? 'Edit widget' : 'New widget'}</SheetTitle>
                    <SheetDescription>
                        Step {state.step} of 3 —{' '}
                        {state.step === 1
                            ? 'choose a chart type'
                            : state.step === 2
                              ? 'pick one or more sources'
                              : 'configure and preview'}
                        .
                    </SheetDescription>
                </SheetHeader>

                <div className="space-y-6 px-4 pb-6">
                    {state.step === 1 && (
                        <div
                            className="grid grid-cols-2 gap-3 sm:grid-cols-3"
                            role="radiogroup"
                            aria-label="Chart type"
                        >
                            {CHART_TYPES.map(({ value, label, icon: Icon }) => (
                                <button
                                    key={value}
                                    type="button"
                                    role="radio"
                                    aria-checked={state.chartType === value}
                                    onClick={() => state.setChartType(value)}
                                    className={`flex flex-col items-center gap-2 rounded-lg border p-4 text-sm transition-colors ${
                                        state.chartType === value
                                            ? 'border-primary bg-accent text-accent-foreground'
                                            : 'border-border hover:bg-muted'
                                    }`}
                                >
                                    <Icon className="size-6" aria-hidden />
                                    {label}
                                </button>
                            ))}
                        </div>
                    )}

                    {state.step === 2 && (
                        <fieldset className="space-y-2">
                            <legend className="mb-1 text-sm font-medium text-foreground">
                                Sources{' '}
                                <span className="text-muted-foreground">
                                    ({selected.length} selected)
                                </span>
                            </legend>
                            {sources.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No fields or calculated fields yet — add some first.
                                </p>
                            ) : (
                                <ul className="max-h-72 divide-y divide-border overflow-y-auto rounded-md border border-border">
                                    {sources.map((source) => {
                                        const checked = state.hasSource({
                                            kind: source.kind,
                                            id: source.id,
                                        });

                                        return (
                                            <li key={`${source.kind}:${source.id}`}>
                                                <label className="flex cursor-pointer items-center gap-3 px-3 py-2 text-sm hover:bg-muted">
                                                    <input
                                                        type="checkbox"
                                                        className="size-4 rounded border-input accent-[var(--primary)]"
                                                        checked={checked}
                                                        onChange={() =>
                                                            state.toggleSource({
                                                                kind: source.kind,
                                                                id: source.id,
                                                            })
                                                        }
                                                    />
                                                    <span className="min-w-0 flex-1 truncate">
                                                        {source.activityName ? (
                                                            <span className="text-muted-foreground">
                                                                {source.activityName} ›{' '}
                                                            </span>
                                                        ) : null}
                                                        {source.label}
                                                        {source.kind === 'calculated_field' ? (
                                                            <span className="text-muted-foreground">
                                                                {' '}
                                                                (KPI)
                                                            </span>
                                                        ) : null}
                                                    </span>
                                                </label>
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </fieldset>
                    )}

                    {state.step === 3 && (
                        <div className="grid gap-5 lg:grid-cols-2">
                            <div className="space-y-4">
                                <div className="space-y-1.5">
                                    <Label htmlFor="widget-name">Name</Label>
                                    <Input
                                        id="widget-name"
                                        value={state.name}
                                        onChange={(e) => state.setName(e.target.value)}
                                        placeholder="Closed incidents per month"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <div className="flex items-center gap-1.5">
                                        <Label htmlFor="widget-aggregation">Aggregation</Label>
                                        <TooltipProvider delayDuration={200}>
                                            <Tooltip>
                                                <TooltipTrigger asChild>
                                                    <button
                                                        type="button"
                                                        aria-label="About aggregation"
                                                        className="rounded text-muted-foreground hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                                    >
                                                        <Info className="size-3.5" aria-hidden />
                                                    </button>
                                                </TooltipTrigger>
                                                <TooltipContent className="max-w-xs">
                                                    How the values in each time period are folded into
                                                    one number. Sum, Average, Min and Max apply to
                                                    number fields; Count works for any field.
                                                </TooltipContent>
                                            </Tooltip>
                                        </TooltipProvider>
                                    </div>
                                    {showAggregation ? (
                                        <>
                                            <select
                                                id="widget-aggregation"
                                                className={SELECT_CLASS}
                                                value={state.aggregation ?? ''}
                                                onChange={(e) =>
                                                    state.setAggregation(
                                                        (e.target.value || null) as AggregationType | null,
                                                    )
                                                }
                                            >
                                                <option value="">Default</option>
                                                {aggregations.map((option) => (
                                                    <option key={option.value} value={option.value}>
                                                        {option.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <p className="text-xs text-muted-foreground">
                                                {AGGREGATION_HINTS[state.aggregation ?? 'default']}
                                            </p>
                                        </>
                                    ) : (
                                        <>
                                            <div className="flex h-9 items-center rounded-md border border-dashed border-input bg-muted/40 px-3 text-sm text-muted-foreground">
                                                {modeLabel}
                                            </div>
                                            {sourceHint !== null && (
                                                <p className="text-xs text-muted-foreground">
                                                    {sourceHint}
                                                </p>
                                            )}
                                        </>
                                    )}
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="widget-time-filter">
                                        Default time grouping
                                    </Label>
                                    <select
                                        id="widget-time-filter"
                                        className={SELECT_CLASS}
                                        value={state.timeFilter}
                                        onChange={(e) =>
                                            state.setTimeFilter(e.target.value as TimeFilter)
                                        }
                                    >
                                        {TIME_FILTERS.map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                    <p className="text-xs text-muted-foreground">
                                        Viewers can change this on the widget.
                                    </p>
                                </div>

                                {/* Colour applies to the visual charts (line/bar/pie); KPI/table ignore it. */}
                                {['line', 'bar', 'pie'].includes(state.chartType) && (
                                    <div className="space-y-1.5">
                                        <Label>Colour</Label>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <button
                                                type="button"
                                                onClick={() => state.setColor(null)}
                                                aria-pressed={state.color === null}
                                                className={cn(
                                                    'h-8 rounded-md border px-2.5 text-xs font-medium transition-colors',
                                                    state.color === null
                                                        ? 'border-primary bg-accent text-accent-foreground'
                                                        : 'border-border text-muted-foreground hover:bg-muted',
                                                )}
                                            >
                                                Default
                                            </button>
                                            {CHART_COLOR_OPTIONS.map(({ key, label }) => (
                                                <button
                                                    key={key}
                                                    type="button"
                                                    title={label}
                                                    aria-label={label}
                                                    aria-pressed={state.color === key}
                                                    onClick={() => state.setColor(key)}
                                                    className={cn(
                                                        'size-8 rounded-full border-2 transition-transform hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
                                                        state.color === key
                                                            ? 'border-foreground ring-2 ring-ring'
                                                            : 'border-white shadow-sm',
                                                    )}
                                                    style={{ backgroundColor: `var(--${key})` }}
                                                />
                                            ))}
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            The chart&apos;s primary colour — Default uses the brand palette.
                                        </p>
                                    </div>
                                )}
                            </div>

                            <div className="rounded-lg border border-border p-4">
                                <p className="mb-2 text-xs font-medium text-muted-foreground">
                                    Preview (sample data)
                                </p>
                                <ChartRenderer
                                    data={mockChartData(
                                        state.chartType,
                                        format,
                                        previewLabels,
                                        previewDistribution,
                                    )}
                                    height={240}
                                    color={chartColor(state.color)}
                                />
                            </div>
                        </div>
                    )}

                    <div className="flex items-center justify-between border-t border-border pt-4">
                        {state.step > 1 ? (
                            <Button variant="outline" onClick={() => state.setStep(state.step - 1)}>
                                <ArrowLeft />
                                Back
                            </Button>
                        ) : (
                            <span />
                        )}

                        {state.step < 3 ? (
                            <Button
                                onClick={() => state.setStep(state.step + 1)}
                                disabled={state.step === 2 && selected.length === 0}
                            >
                                Next
                                <ArrowRight />
                            </Button>
                        ) : (
                            <Button
                                onClick={submit}
                                disabled={state.name.trim() === '' || selected.length === 0}
                            >
                                {widget ? 'Save changes' : 'Create widget'}
                            </Button>
                        )}
                    </div>
                </div>
            </SheetContent>
        </Sheet>
    );
}
