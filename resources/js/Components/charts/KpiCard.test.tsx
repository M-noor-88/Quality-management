import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { KpiCard } from '@/Components/charts/KpiCard';

describe('KpiCard', () => {
    it('renders a single headline value with its period', () => {
        render(<KpiCard tiles={[{ label: 'Closed', value: 42, period: '2026-04' }]} format="number" />);

        expect(screen.getByText('42')).toBeInTheDocument();
        expect(screen.getByText('2026-04')).toBeInTheDocument();
    });

    it('formats a percentage and lays out multiple labelled tiles', () => {
        render(
            <KpiCard
                tiles={[
                    { label: 'Rate', value: 80, period: '2026-04' },
                    { label: 'Other', value: 12, period: '2026-04' },
                ]}
                format="percentage"
            />,
        );

        expect(screen.getByText('80%')).toBeInTheDocument();
        expect(screen.getByText('Rate')).toBeInTheDocument();
        expect(screen.getByText('Other')).toBeInTheDocument();
    });

    it('shows an em dash for a null value', () => {
        render(<KpiCard tiles={[{ label: 'x', value: null, period: null }]} format="number" />);

        expect(screen.getByText('—')).toBeInTheDocument();
    });

    it('draws a needle gauge with a derived max bound', () => {
        render(<KpiCard tiles={[{ label: 'Notes', value: 42, period: null }]} format="number" />);

        // The value, plus the gauge bounds (0 … a nice ceiling above 42).
        expect(screen.getByText('42')).toBeInTheDocument();
        expect(screen.getByText('50')).toBeInTheDocument();
        expect(screen.getByRole('img')).toHaveAttribute('aria-label', '42 of 50');
    });
});
