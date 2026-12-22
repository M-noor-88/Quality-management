import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { FieldEditor } from './FieldEditor';
import type { FieldNode } from '@/types';

function lockedField(): FieldNode {
    return {
        id: 1,
        activityId: 1,
        name: 'Count',
        technicalName: 'count',
        type: 'number',
        isRequired: false,
        requiresEvidence: false,
        showInDashboard: false,
        showInReport: false,
        validationRules: {},
        hasValues: true,
        sortOrder: 0,
    };
}

describe('FieldEditor', () => {
    it('prefills the technical name from the display name as you type', () => {
        render(<FieldEditor open onOpenChange={() => {}} activityId={1} field={null} />);

        fireEvent.change(screen.getByLabelText('Name'), { target: { value: 'Number of Audits' } });
        expect(screen.getByLabelText('Technical name')).toHaveValue('number_of_audits');
    });

    it('stops following the display name once the technical name is edited by hand', () => {
        render(<FieldEditor open onOpenChange={() => {}} activityId={1} field={null} />);

        fireEvent.change(screen.getByLabelText('Name'), { target: { value: 'Number of Audits' } });
        fireEvent.change(screen.getByLabelText('Technical name'), { target: { value: 'audit_count' } });
        fireEvent.change(screen.getByLabelText('Name'), { target: { value: 'Something Else' } });

        expect(screen.getByLabelText('Technical name')).toHaveValue('audit_count');
    });

    it('leaves the technical name empty for a name with no Latin characters', () => {
        render(<FieldEditor open onOpenChange={() => {}} activityId={1} field={null} />);

        // An Arabic name has no honest client-side slug — the author types the identifier they want.
        fireEvent.change(screen.getByLabelText('Name'), { target: { value: 'رقم الخلطة' } });
        expect(screen.getByLabelText('Technical name')).toHaveValue('');
    });

    it('fixes the technical name on an existing field', () => {
        render(<FieldEditor open onOpenChange={() => {}} activityId={1} field={lockedField()} />);

        const input = screen.getByLabelText('Technical name');
        expect(input).toHaveValue('count');
        expect(input).toBeDisabled();
    });

    it('locks the type when the field already has data', () => {
        render(<FieldEditor open onOpenChange={() => {}} activityId={1} field={lockedField()} />);

        expect(screen.getByText('Type locked')).toBeInTheDocument();
        expect(screen.getByLabelText('Type')).toBeDisabled();
    });

    it('adds allowed values as chips for a dropdown', () => {
        render(<FieldEditor open onOpenChange={() => {}} activityId={1} field={null} />);

        fireEvent.change(screen.getByLabelText('Type'), { target: { value: 'dropdown' } });
        fireEvent.change(screen.getByPlaceholderText(/Add an option/i), { target: { value: 'Low' } });
        fireEvent.click(screen.getByRole('button', { name: 'Add' }));

        // Appears as a chip and as a live-preview option.
        expect(screen.getByRole('button', { name: 'Remove Low' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'Low' })).toBeInTheDocument();
    });
});
