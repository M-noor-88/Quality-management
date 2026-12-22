import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { RecordFilterBar } from '@/Components/forms/RecordFilterBar';
import type { RecordFilterOptions } from '@/types';

const get = vi.fn();
vi.mock('@inertiajs/react', () => ({
    router: { get: (...args: unknown[]) => get(...args) },
}));

const OPTIONS: RecordFilterOptions = {
    users: [
        { id: 5, name: 'Alice' },
        { id: 6, name: 'Bob' },
    ],
    statuses: [
        { value: 'draft', label: 'Draft' },
        { value: 'submitted', label: 'Submitted' },
    ],
};

describe('RecordFilterBar', () => {
    beforeEach(() => get.mockClear());

    it('re-queries the page with the picked contributor (snake_case + preserved activity)', () => {
        render(
            <RecordFilterBar
                action="/data-entry/activities/12"
                options={OPTIONS}
                filters={{}}
                extraQuery={{ activity: '12' }}
                only={['records', 'filters']}
            />,
        );

        fireEvent.change(screen.getByLabelText('By user'), { target: { value: '6' } });

        expect(get).toHaveBeenCalledTimes(1);
        const [url, params, options] = get.mock.calls[0];
        expect(url).toBe('/data-entry/activities/12');
        expect(params).toEqual({ activity: '12', created_by: '6' });
        expect(options).toMatchObject({
            only: ['records', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    });

    it('clears every filter at once', () => {
        render(
            <RecordFilterBar
                action="/data-entry/activities/12"
                options={OPTIONS}
                filters={{ from: '2026-01-01', createdById: 6 }}
            />,
        );

        fireEvent.click(screen.getByText('Clear'));

        const [, params] = get.mock.calls[0];
        expect(params).toEqual({});
    });

    it('hides Clear when no filter is active', () => {
        render(<RecordFilterBar action="/x" options={OPTIONS} filters={{}} />);

        expect(screen.queryByText('Clear')).not.toBeInTheDocument();
    });
});
