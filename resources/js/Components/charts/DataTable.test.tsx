import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { ChartDataTable } from '@/Components/charts/DataTable';

describe('ChartDataTable', () => {
    it('formats numeric columns and leaves a label column as text', () => {
        render(
            <ChartDataTable
                columns={['Month', 'Count']}
                rows={[
                    ['Jan', 12],
                    ['Feb', 0],
                ]}
                format="number"
            />,
        );
        expect(screen.getByText('Jan')).toBeInTheDocument();
        expect(screen.getByText('12')).toBeInTheDocument();
    });

    it('renders string cells in categorical columns instead of a misleading dash', () => {
        // The platform health table mixes string columns (Status/Setup) with numeric ones.
        render(
            <ChartDataTable
                columns={['Organization', 'Status', 'Users', 'Setup']}
                rows={[['Acme', 'Active', 5, 'Complete']]}
                format="number"
            />,
        );
        expect(screen.getByText('Acme')).toBeInTheDocument();
        expect(screen.getByText('Active')).toBeInTheDocument();
        expect(screen.getByText('Complete')).toBeInTheDocument();
        expect(screen.getByText('5')).toBeInTheDocument();
    });

    it('shows a dash for null numeric cells', () => {
        render(
            <ChartDataTable columns={['Month', 'Count']} rows={[['Jan', null]]} format="number" />,
        );
        expect(screen.getByText('—')).toBeInTheDocument();
    });

    it('renders a link cell as an anchor to its href (Feature B)', () => {
        render(
            <ChartDataTable
                columns={['Period', 'File']}
                rows={[
                    ['2026-03-01', { href: '/analytics/widgets/1/evidence/2', label: 'march.pdf' }],
                ]}
                format="number"
            />,
        );
        const link = screen.getByRole('link', { name: /march\.pdf/ });
        expect(link).toHaveAttribute('href', '/analytics/widgets/1/evidence/2');
        expect(link).toHaveAttribute('target', '_blank');
    });

    it('formats a Share column as a percentage while Count stays a number (Feature A)', () => {
        render(
            <ChartDataTable
                columns={['Value', 'Count', 'Share']}
                rows={[
                    ['Pass', 3, 75],
                    ['Fail', 1, 25],
                ]}
                format="number"
                columnFormats={['number', 'number', 'percentage']}
            />,
        );
        expect(screen.getByText('3')).toBeInTheDocument(); // Count: plain number
        expect(screen.getByText('75%')).toBeInTheDocument(); // Share: percentage
        expect(screen.getByText('25%')).toBeInTheDocument();
    });
});
