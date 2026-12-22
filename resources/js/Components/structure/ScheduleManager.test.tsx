import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { ScheduleManager } from '@/Components/structure/ScheduleManager';
import type { ScheduleFrequencyOption } from '@/types';

const post = vi.fn();
const del = vi.fn();
vi.mock('@inertiajs/react', () => ({
    router: {
        post: (...args: unknown[]) => post(...args),
        delete: (...args: unknown[]) => del(...args),
    },
}));

const FREQUENCIES: ScheduleFrequencyOption[] = [
    { value: 'weekly', label: 'Weekly' },
    { value: 'monthly', label: 'Monthly' },
    { value: 'quarterly', label: 'Quarterly' },
    { value: 'yearly', label: 'Yearly' },
];

describe('ScheduleManager', () => {
    beforeEach(() => {
        post.mockClear();
        del.mockClear();
    });

    it('adds a schedule with the chosen cadence', () => {
        render(
            <ScheduleManager
                activityId={3}
                departmentName="Production"
                schedule={null}
                frequencies={FREQUENCIES}
            />,
        );

        // Unscheduled → an Add button, no Remove, and the department named in the hint.
        expect(screen.getByRole('button', { name: /Add schedule/ })).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Remove/ })).not.toBeInTheDocument();
        expect(screen.getByText(/Production/)).toBeInTheDocument();

        fireEvent.change(screen.getByLabelText('Frequency'), { target: { value: 'quarterly' } });
        fireEvent.change(screen.getByLabelText('Next due date'), { target: { value: '2026-03-31' } });
        fireEvent.click(screen.getByRole('button', { name: /Add schedule/ }));

        expect(post).toHaveBeenCalledTimes(1);
        const [url, payload] = post.mock.calls[0];
        expect(url).toBe('/structure/activities/3/schedule');
        expect(payload).toMatchObject({
            frequency: 'quarterly',
            next_due_on: '2026-03-31',
            reminder_lead_days: 3,
            is_active: true,
        });
    });

    it('edits and removes an existing schedule', () => {
        render(
            <ScheduleManager
                activityId={9}
                departmentName="QA"
                schedule={{ frequency: 'monthly', nextDueOn: '2026-02-28', reminderLeadDays: 5, isActive: true }}
                frequencies={FREQUENCIES}
            />,
        );

        expect(screen.getByRole('button', { name: /Save schedule/ })).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /Remove/ }));
        expect(del).toHaveBeenCalledWith('/structure/activities/9/schedule', expect.anything());
    });
});
