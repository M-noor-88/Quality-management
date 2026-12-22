import type { ApexOptions } from 'apexcharts';
import { render } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import ApexChart from '@/Components/charts/ApexChart';

// Capture the options ApexCharts is handed, without rendering the real (heavy) chart library.
let captured: { options: ApexOptions; type: string } | null = null;
vi.mock('react-apexcharts', () => ({
    default: (props: { options: ApexOptions; type: string }) => {
        captured = { options: props.options, type: props.type };
        return <div data-testid="apex-chart" />;
    },
}));

/** Invoke a captured Apex dataLabels formatter with a value (the signature Apex uses at runtime). */
function label(value: number): string {
    const formatter = captured?.options.dataLabels?.formatter as
        | ((val: number) => string)
        | undefined;

    return formatter ? formatter(value) : '';
}

describe('ApexChart', () => {
    beforeEach(() => {
        captured = null;
    });

    it('labels pie slices with their percentage share', () => {
        render(
            <ApexChart
                data={{
                    type: 'pie',
                    format: 'number',
                    labels: ['Yes', 'No'],
                    values: [2, 1],
                    distribution: true,
                }}
            />,
        );

        expect(captured?.type).toBe('pie');
        expect(captured?.options.dataLabels?.enabled).toBe(true);
        expect(label(60)).toBe('60%'); // Apex hands a pie formatter the already-computed percentage
    });

    it('labels distribution bars with their share of the total', () => {
        render(
            <ApexChart
                data={{
                    type: 'bar',
                    format: 'number',
                    distribution: true,
                    categories: ['A', 'B'],
                    series: [{ name: 'Records', data: [3, 1] }],
                }}
            />,
        );

        expect(captured?.options.dataLabels?.enabled).toBe(true);
        expect(label(3)).toBe('75%'); // 3 of a total 4
    });

    it('leaves data labels off for a normal (non-distribution) bar', () => {
        render(
            <ApexChart
                data={{
                    type: 'bar',
                    format: 'number',
                    categories: ['Jan', 'Feb'],
                    series: [{ name: 'Closed', data: [5, 8] }],
                }}
            />,
        );

        expect(captured?.options.dataLabels?.enabled ?? false).toBe(false);
    });
});
