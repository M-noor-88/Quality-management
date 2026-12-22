import { beforeEach, describe, expect, it } from 'vitest';

import { useChartWizardStore, widgetSeed } from '@/stores/chartWizardStore';
import type { WidgetNode } from '@/types';

describe('chartWizardStore', () => {
    beforeEach(() => {
        useChartWizardStore.getState().reset(widgetSeed(null));
    });

    it('starts empty on step 1', () => {
        const state = useChartWizardStore.getState();
        expect(state.step).toBe(1);
        expect(state.sources).toEqual([]);
        expect(state.chartType).toBe('bar');
    });

    it('toggles sources on and off', () => {
        const store = useChartWizardStore.getState();
        store.toggleSource({ kind: 'field', id: 7 });
        store.toggleSource({ kind: 'calculated_field', id: 3 });
        expect(useChartWizardStore.getState().sources).toHaveLength(2);

        store.toggleSource({ kind: 'field', id: 7 }); // off
        expect(useChartWizardStore.getState().sources).toEqual([{ kind: 'calculated_field', id: 3 }]);
    });

    it('maps each source into exactly one of the two columns', () => {
        const store = useChartWizardStore.getState();
        store.setName('Closed vs rate');
        store.setChartType('line');
        store.toggleSource({ kind: 'field', id: 7 });
        store.toggleSource({ kind: 'calculated_field', id: 3 });
        store.setAggregation('sum');
        store.setTimeFilter('monthly');

        expect(useChartWizardStore.getState().payload()).toEqual({
            name: 'Closed vs rate',
            chart_type: 'line',
            aggregation: 'sum',
            time_filter: 'monthly',
            config: { color: null },
            sources: [
                { source_field_id: 7, source_calculated_field_id: null },
                { source_field_id: null, source_calculated_field_id: 3 },
            ],
        });
    });

    it('carries the chosen colour into the payload config (default is null)', () => {
        const store = useChartWizardStore.getState();
        expect(useChartWizardStore.getState().payload().config).toEqual({ color: null });

        store.setColor('chart-3');
        expect(useChartWizardStore.getState().payload().config).toEqual({ color: 'chart-3' });
    });

    it('seeds the colour from an existing widget config', () => {
        const seed = widgetSeed({
            id: 1,
            name: 'X',
            chartType: 'bar',
            sources: [],
            sourceLabel: '',
            aggregation: null,
            timeFilter: 'all_time',
            config: { color: 'chart-2' },
        });
        expect(seed.color).toBe('chart-2');
    });

    it('seeds from an existing widget for editing', () => {
        const widget: WidgetNode = {
            id: 9,
            name: 'Incidents',
            chartType: 'line',
            sources: [
                { kind: 'field', id: 5, label: 'Incidents' },
                { kind: 'calculated_field', id: 2, label: 'Rate' },
            ],
            sourceLabel: 'Incidents, Rate',
            aggregation: 'count',
            timeFilter: 'yearly',
            config: {},
        };

        const seed = widgetSeed(widget);
        expect(seed).toMatchObject({ name: 'Incidents', chartType: 'line', timeFilter: 'yearly' });
        expect(seed.sources).toEqual([
            { kind: 'field', id: 5 },
            { kind: 'calculated_field', id: 2 },
        ]);
    });
});
