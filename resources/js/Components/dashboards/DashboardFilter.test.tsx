import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { DashboardFilter } from '@/Components/dashboards/DashboardFilter';
import type { DashboardFilterOptions } from '@/types';

const OPTIONS: DashboardFilterOptions = {
    departments: [
        { id: 5, name: 'Quality' },
        { id: 6, name: 'Safety' },
    ],
    managementSystems: [{ id: 1, name: 'ISO 9001', standardCode: 'ISO 9001' }],
};

describe('DashboardFilter', () => {
    it('emits a department selection', () => {
        const onChange = vi.fn();
        render(<DashboardFilter options={OPTIONS} filters={{}} onChange={onChange} />);

        fireEvent.change(screen.getByLabelText('Department'), { target: { value: '6' } });

        expect(onChange).toHaveBeenCalledWith({ departmentId: 6 });
    });

    it('emits a management-system selection', () => {
        const onChange = vi.fn();
        render(<DashboardFilter options={OPTIONS} filters={{}} onChange={onChange} />);

        fireEvent.change(screen.getByLabelText('Management system'), { target: { value: '1' } });

        expect(onChange).toHaveBeenCalledWith({ managementSystemId: 1 });
    });

    it('emits a from-date', () => {
        const onChange = vi.fn();
        render(<DashboardFilter options={OPTIONS} filters={{}} onChange={onChange} />);

        fireEvent.change(screen.getByLabelText('From'), { target: { value: '2026-01-01' } });

        expect(onChange).toHaveBeenCalledWith({ from: '2026-01-01' });
    });

    it('clears every filter at once', () => {
        const onChange = vi.fn();
        render(
            <DashboardFilter
                options={OPTIONS}
                filters={{ departmentId: 6, from: '2026-01-01' }}
                onChange={onChange}
            />,
        );

        fireEvent.click(screen.getByText('Clear'));

        expect(onChange).toHaveBeenCalledWith({});
    });

    it('hides Clear when no filter is active', () => {
        render(<DashboardFilter options={OPTIONS} filters={{}} onChange={vi.fn()} />);

        expect(screen.queryByText('Clear')).not.toBeInTheDocument();
    });
});
