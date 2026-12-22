import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { ChartWizard } from '@/Components/analytics/ChartWizard';
import { useChartWizardStore, widgetSeed } from '@/stores/chartWizardStore';
import type { ChartSource } from '@/types';

const post = vi.fn();
vi.mock('@inertiajs/react', () => ({
    router: { post: (...args: unknown[]) => post(...args), put: vi.fn() },
}));
// Defensive: the step-3 preview may render a chart; stub the heavy wrapper.
vi.mock('react-apexcharts', () => ({ default: () => <div data-testid="apex-chart" /> }));

const SOURCES: ChartSource[] = [
    {
        id: 7,
        kind: 'field',
        label: 'Closed',
        technicalName: 'closed',
        activityId: 1,
        activityName: 'Audit',
        isNumeric: true,
        outputType: null,
        fieldType: 'number',
        isCategorical: false,
        hasFiles: false,
    },
    {
        id: 3,
        kind: 'calculated_field',
        label: 'Closure Rate',
        technicalName: 'closure_rate',
        activityId: 1,
        activityName: 'Audit',
        isNumeric: true,
        outputType: 'percentage',
        fieldType: null,
        isCategorical: false,
        hasFiles: false,
    },
    {
        id: 9,
        kind: 'field',
        label: 'Result',
        technicalName: 'result',
        activityId: 1,
        activityName: 'Audit',
        isNumeric: false,
        outputType: null,
        fieldType: 'dropdown',
        isCategorical: true,
        hasFiles: false,
    },
    {
        id: 12,
        kind: 'field',
        label: 'Doc',
        technicalName: 'doc',
        activityId: 1,
        activityName: 'Audit',
        isNumeric: false,
        outputType: null,
        fieldType: 'file',
        isCategorical: false,
        hasFiles: true,
    },
];

describe('ChartWizard', () => {
    beforeEach(() => {
        post.mockClear();
        useChartWizardStore.getState().reset(widgetSeed(null));
    });

    it('walks type → sources → configure and posts the mapped multi-source payload', () => {
        render(<ChartWizard open onOpenChange={vi.fn()} sources={SOURCES} widget={null} />);

        // Step 1 — choose KPI (keeps the preview chart-library-free), then advance.
        fireEvent.click(screen.getByRole('radio', { name: /KPI/ }));
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));

        // Step 2 — Next is gated until at least one source is checked; pick two.
        expect(screen.getByRole('button', { name: /Next/ })).toBeDisabled();
        fireEvent.click(screen.getByRole('checkbox', { name: /Closed/ }));
        fireEvent.click(screen.getByRole('checkbox', { name: /Closure Rate/ }));
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));

        // Step 3 — name + submit.
        fireEvent.change(screen.getByLabelText('Name'), { target: { value: 'Closed + rate' } });
        fireEvent.click(screen.getByRole('button', { name: /Create widget/ }));

        expect(post).toHaveBeenCalledTimes(1);
        const [url, payload] = post.mock.calls[0];
        expect(url).toBe('/analytics/widgets');
        expect(payload).toMatchObject({
            name: 'Closed + rate',
            chart_type: 'kpi',
            sources: [
                { source_field_id: 7, source_calculated_field_id: null },
                { source_field_id: null, source_calculated_field_id: 3 },
            ],
        });
    });

    it('does not advance past source selection without a source', () => {
        render(<ChartWizard open onOpenChange={vi.fn()} sources={SOURCES} widget={null} />);

        fireEvent.click(screen.getByRole('button', { name: /Next/ })); // → step 2
        expect(screen.getByRole('checkbox', { name: /Closed/ })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Next/ })).toBeDisabled();
    });

    it('explains the selected aggregation on the configure step', () => {
        render(<ChartWizard open onOpenChange={vi.fn()} sources={SOURCES} widget={null} />);

        // Walk to step 3 (KPI keeps the preview chart-library-free), picking one numeric source.
        fireEvent.click(screen.getByRole('radio', { name: /KPI/ }));
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));
        fireEvent.click(screen.getByRole('checkbox', { name: /Closed/ }));
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));

        // The default hint shows, then updates when an aggregation is chosen.
        expect(screen.getByText(/Sensible default/i)).toBeInTheDocument();
        fireEvent.change(screen.getByLabelText('Aggregation'), { target: { value: 'avg' } });
        expect(screen.getByText(/Mean of the values/i)).toBeInTheDocument();
    });

    it('swaps aggregation for a value-breakdown note on a choice field (Feature A)', () => {
        render(<ChartWizard open onOpenChange={vi.fn()} sources={SOURCES} widget={null} />);

        // Pie → the dropdown "Result" field.
        fireEvent.click(screen.getByRole('radio', { name: /Pie/ }));
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));
        fireEvent.click(screen.getByRole('checkbox', { name: /Result/ }));
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));

        // No aggregation selector; a breakdown mode + explanation instead.
        expect(screen.queryByLabelText('Aggregation')).not.toBeInTheDocument();
        expect(screen.getByText('Value breakdown')).toBeInTheDocument();
        expect(screen.getByText(/broken down by value/i)).toBeInTheDocument();
    });

    it('steers a File field to a Table with a download-links hint (Feature B)', () => {
        render(<ChartWizard open onOpenChange={vi.fn()} sources={SOURCES} widget={null} />);

        // Default chart type is Bar; pick the File field "Doc".
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));
        fireEvent.click(screen.getByRole('checkbox', { name: /Doc/ }));
        fireEvent.click(screen.getByRole('button', { name: /Next/ }));

        expect(screen.getByText('Download links')).toBeInTheDocument();
        expect(screen.getByText(/set the chart type to Table/i)).toBeInTheDocument();
    });
});
