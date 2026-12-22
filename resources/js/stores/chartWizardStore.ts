import { create } from 'zustand';

import type { AggregationType, ChartType, TimeFilter, WidgetNode } from '@/types';

/** One selected source in the wizard. */
export interface WizardSource {
    kind: 'field' | 'calculated_field';
    id: number;
}

/**
 * One Zustand store per feature (Arch §10.3) — the 3-step chart wizard's draft: step 1 picks the
 * chart type, step 2 the one OR MORE sources (fields / calculated fields), step 3 the aggregation,
 * default time grouping, name + config. `reset()` seeds it for create or edit; `payload()` builds
 * the POST/PUT body with the per-row exactly-one-input shape (R-3).
 */
interface ChartWizardSeed {
    name: string;
    chartType: ChartType;
    sources: WizardSource[];
    aggregation: AggregationType | null;
    timeFilter: TimeFilter;
    /** Author-chosen colour key (e.g. `chart-1`); null = the default brand palette. */
    color: string | null;
}

interface ChartWizardState extends ChartWizardSeed {
    step: number;

    reset: (seed: ChartWizardSeed) => void;
    setStep: (step: number) => void;
    setName: (name: string) => void;
    setChartType: (chartType: ChartType) => void;
    toggleSource: (source: WizardSource) => void;
    hasSource: (source: WizardSource) => boolean;
    setAggregation: (aggregation: AggregationType | null) => void;
    setTimeFilter: (timeFilter: TimeFilter) => void;
    setColor: (color: string | null) => void;
    payload: () => WidgetPayload;
}

/**
 * The POST/PUT body the wizard submits (snake_case, matching StoreWidgetRequest). A `type` alias
 * (not an interface) so it carries an implicit index signature and satisfies Inertia's RequestPayload.
 * `config` holds presentation options (the chosen colour) — persisted in the widget's `config` JSON.
 */
export type WidgetPayload = {
    name: string;
    chart_type: ChartType;
    aggregation: AggregationType | null;
    time_filter: TimeFilter;
    config: { color: string | null };
    sources: { source_field_id: number | null; source_calculated_field_id: number | null }[];
};

const INITIAL: ChartWizardSeed = {
    name: '',
    chartType: 'bar',
    sources: [],
    aggregation: null,
    timeFilter: 'all_time',
    color: null,
};

const sameSource = (a: WizardSource, b: WizardSource): boolean =>
    a.kind === b.kind && a.id === b.id;

export const useChartWizardStore = create<ChartWizardState>((set, get) => ({
    ...INITIAL,
    step: 1,

    reset: (seed) => set({ ...seed, step: 1 }),

    setStep: (step) => set({ step }),
    setName: (name) => set({ name }),
    setChartType: (chartType) => set({ chartType }),

    toggleSource: (source) =>
        set((state) => ({
            sources: state.sources.some((s) => sameSource(s, source))
                ? state.sources.filter((s) => !sameSource(s, source))
                : [...state.sources, source],
        })),

    hasSource: (source) => get().sources.some((s) => sameSource(s, source)),

    setAggregation: (aggregation) => set({ aggregation }),
    setTimeFilter: (timeFilter) => set({ timeFilter }),
    setColor: (color) => set({ color }),

    payload: () => {
        const state = get();

        return {
            name: state.name,
            chart_type: state.chartType,
            aggregation: state.aggregation,
            time_filter: state.timeFilter,
            config: { color: state.color },
            sources: state.sources.map((source) => ({
                source_field_id: source.kind === 'field' ? source.id : null,
                source_calculated_field_id: source.kind === 'calculated_field' ? source.id : null,
            })),
        };
    },
}));

/** Seed the wizard store from an existing widget (edit) or empty defaults (create). */
export function widgetSeed(widget: WidgetNode | null): ChartWizardSeed {
    if (widget === null) {
        return { ...INITIAL, sources: [] };
    }

    return {
        name: widget.name,
        chartType: widget.chartType,
        sources: widget.sources.map((source) => ({ kind: source.kind, id: source.id })),
        aggregation: widget.aggregation,
        timeFilter: widget.timeFilter,
        color: typeof widget.config?.color === 'string' ? widget.config.color : null,
    };
}
