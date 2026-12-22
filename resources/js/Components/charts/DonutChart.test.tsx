import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { DonutChart } from '@/Components/charts/DonutChart';

function renderDonut(slices: { label: string; value: number }[]) {
    return render(
        <DonutChart
            slices={slices}
            centreValue={String(slices.length)}
            centreLabel="systems"
            ariaLabel="Test donut"
        />,
    );
}

describe('DonutChart', () => {
    it('lays slices end to end so the ring closes exactly once', () => {
        const { container } = renderDonut([
            { label: 'A', value: 1 },
            { label: 'B', value: 1 },
            { label: 'C', value: 2 },
        ]);

        // One track circle plus one circle per slice.
        const circles = [...container.querySelectorAll('circle')];
        expect(circles).toHaveLength(4);

        // Each slice starts where the previous one ended: offset(n) === sum of lengths before it.
        const arcs = circles.slice(1).map((node) => ({
            length: Number(node.getAttribute('stroke-dasharray')?.split(' ')[0]),
            offset: -Number(node.getAttribute('stroke-dashoffset')),
        }));

        expect(arcs[0].offset).toBeCloseTo(0);
        expect(arcs[1].offset).toBeCloseTo(arcs[0].length);
        expect(arcs[2].offset).toBeCloseTo(arcs[0].length + arcs[1].length);

        // And the three arcs together are the full circumference — no gap, no overlap.
        const circumference = arcs.reduce((sum, arc) => sum + arc.length, 0);
        const track = Number(circles[0].getAttribute('r')) * 2 * Math.PI;
        expect(circumference).toBeCloseTo(track);
    });

    it('paints from theme tokens so a palette switch reaches it', () => {
        const { container } = renderDonut([{ label: 'A', value: 1 }]);

        const strokes = [...container.querySelectorAll('circle')].map((node) =>
            node.getAttribute('stroke'),
        );

        // No hex literals: every colour is a custom property the palette redefines.
        expect(strokes.every((stroke) => stroke?.startsWith('var(--'))).toBe(true);
    });

    it('shows each slice’s share alongside its count', () => {
        renderDonut([
            { label: 'ISO 9001', value: 3 },
            { label: 'ISO 45001', value: 1 },
        ]);

        expect(screen.getByText('ISO 9001')).toBeInTheDocument();
        expect(screen.getByText('75%')).toBeInTheDocument();
        expect(screen.getByText('25%')).toBeInTheDocument();
    });

    it('renders nothing rather than an empty ring when there is no data', () => {
        const { container } = renderDonut([{ label: 'A', value: 0 }]);

        expect(container).toBeEmptyDOMElement();
    });
});
