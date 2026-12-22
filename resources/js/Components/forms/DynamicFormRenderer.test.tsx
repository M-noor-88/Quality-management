import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { DynamicFormRenderer } from './DynamicFormRenderer';
import type { FieldNode, FieldType } from '@/types';

function field(
    overrides: Partial<FieldNode> & { type: FieldType; technicalName: string; name: string },
): FieldNode {
    return {
        id: 1,
        activityId: 1,
        isRequired: false,
        requiresEvidence: false,
        showInDashboard: false,
        showInReport: false,
        validationRules: {},
        hasValues: false,
        sortOrder: 0,
        ...overrides,
    };
}

const fields: FieldNode[] = [
    field({
        id: 1,
        name: 'Count',
        technicalName: 'count',
        type: 'number',
        isRequired: true,
        validationRules: { min: 0, max: 100 },
    }),
    field({ id: 2, name: 'Note', technicalName: 'note', type: 'text' }),
];

function renderForm(onSubmit = vi.fn()) {
    render(
        <DynamicFormRenderer
            fields={fields}
            defaultPeriod="2026-06-03"
            canUploadEvidence={false}
            processing={false}
            serverErrors={{}}
            submitLabel="Save"
            onSubmit={onSubmit}
        />,
    );
    return onSubmit;
}

describe('DynamicFormRenderer', () => {
    it('renders an input per field plus the period date', () => {
        renderForm();
        expect(screen.getByLabelText(/Period date/)).toBeInTheDocument();
        expect(screen.getByLabelText(/Count/)).toBeInTheDocument();
        expect(screen.getByLabelText(/Note/)).toBeInTheDocument();
    });

    it('submits the collected values when valid', async () => {
        const onSubmit = renderForm();

        fireEvent.change(screen.getByLabelText(/Count/), { target: { value: '5' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        await waitFor(() => expect(onSubmit).toHaveBeenCalledTimes(1));
        const payload = onSubmit.mock.calls[0][0];
        expect(payload.period_date).toBe('2026-06-03');
        expect(payload.values.count).toBe(5);
    });

    it('blocks submission and surfaces an error when a required field is empty', async () => {
        const onSubmit = renderForm();

        fireEvent.click(screen.getByRole('button', { name: 'Save' }));

        await waitFor(() => expect(screen.getByText('Enter a number')).toBeInTheDocument());
        expect(onSubmit).not.toHaveBeenCalled();
    });

    it('shows a server-side error keyed by the field path', () => {
        render(
            <DynamicFormRenderer
                fields={fields}
                defaultPeriod="2026-06-03"
                canUploadEvidence={false}
                processing={false}
                serverErrors={{ 'values.count': 'Already recorded for this period' }}
                submitLabel="Save"
                onSubmit={vi.fn()}
            />,
        );

        expect(screen.getByText('Already recorded for this period')).toBeInTheDocument();
    });
});
