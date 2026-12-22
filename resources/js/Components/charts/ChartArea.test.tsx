import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { ChartArea } from '@/Components/charts/ChartArea';
import type { ChartData } from '@/types';

function line(data: number[], format: ChartData['format'] = 'number'): ChartData {
    return {
        type: 'line',
        format,
        categories: data.map((_, index) => `2026-${String(index + 1).padStart(2, '0')}`),
        series: [{ name: 'Organizations', data }],
    };
}

describe('ChartArea', () => {
    it('closes the fill down to the baseline so the area reads as filled', () => {
        const { container } = render(<ChartArea data={line([1, 2, 3])} ariaLabel="Growth" />);

        const fill = container.querySelector('path[fill^="url("]');
        // The path must return to the baseline at both ends and close, or the gradient paints a
        // ribbon rather than an area.
        expect(fill?.getAttribute('d')).toMatch(/^M \d+(\.\d+)?,200 L .* Z$/);
    });

    it('survives a flat series instead of dividing by zero', () => {
        const { container } = render(<ChartArea data={line([1, 1, 1])} ariaLabel="Flat" />);

        const points = container.querySelector('path[fill="none"]')?.getAttribute('d') ?? '';
        expect(points).not.toContain('NaN');
        // A flat run sits on one level rather than collapsing out of the box.
        expect(container.querySelector('svg')).toBeInTheDocument();
    });

    it('states the scale rather than leaving it to be inferred', () => {
        render(<ChartArea data={line([4, 9, 12])} ariaLabel="Growth" />);

        expect(screen.getByText('12')).toBeInTheDocument(); // max
        expect(screen.getByText('0')).toBeInTheDocument(); // baseline
    });

    it('marks a percentage scale as a percentage', () => {
        render(<ChartArea data={line([10, 50, 70], 'percentage')} ariaLabel="Setup" />);

        expect(screen.getByText('70%')).toBeInTheDocument();
    });

    it('gives each instance its own gradient id', () => {
        const { container } = render(
            <>
                <ChartArea data={line([1, 2])} ariaLabel="One" />
                <ChartArea data={line([3, 4])} ariaLabel="Two" />
            </>,
        );

        const ids = [...container.querySelectorAll('linearGradient')].map((node) => node.id);
        // A shared id would make the second chart silently paint with the first one's colours.
        expect(new Set(ids).size).toBe(ids.length);
    });
});
