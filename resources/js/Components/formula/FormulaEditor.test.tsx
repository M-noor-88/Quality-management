import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { useFormulaEditorStore } from '@/stores/formulaEditorStore';
import type { FormulaIdentifier } from '@/types';

import { FormulaEditor } from './FormulaEditor';

const IDENTIFIERS: FormulaIdentifier[] = [
    { technicalName: 'closed', label: 'Closed', kind: 'field' },
    { technicalName: 'total', label: 'Total', kind: 'field' },
    { technicalName: 'closure_rate', label: 'Closure Rate', kind: 'calculated_field' },
];

function changeExpression(value: string, caret = value.length) {
    fireEvent.change(screen.getByRole('combobox'), { target: { value, selectionStart: caret } });
}

describe('FormulaEditor autocomplete', () => {
    beforeEach(() => {
        useFormulaEditorStore.setState({ expression: '', frontendError: null, backendError: null });
    });

    it('suggests matching identifiers after 3 characters, badged by kind', () => {
        render(<FormulaEditor identifiers={IDENTIFIERS} />);
        changeExpression('clo');

        expect(screen.getByRole('listbox')).toBeInTheDocument();
        expect(screen.getByText('closed')).toBeInTheDocument();
        expect(screen.getByText('closure_rate')).toBeInTheDocument();
        expect(screen.queryByText('total')).not.toBeInTheDocument();
        expect(screen.getByText('KPI')).toBeInTheDocument(); // closure_rate badge
    });

    it('lists every candidate after an @ mention', () => {
        render(<FormulaEditor identifiers={IDENTIFIERS} />);
        changeExpression('@');

        expect(screen.getAllByRole('option')).toHaveLength(3);
    });

    it('inserts the chosen identifier into the expression', () => {
        render(<FormulaEditor identifiers={IDENTIFIERS} />);
        changeExpression('clo');

        fireEvent.mouseDown(screen.getByText('closed'));

        expect((screen.getByRole('combobox') as HTMLTextAreaElement).value).toBe('closed');
    });

    it('inserts a function template from the toolbar', () => {
        render(<FormulaEditor identifiers={IDENTIFIERS} />);
        fireEvent.click(screen.getByRole('button', { name: 'SUM' }));

        expect((screen.getByRole('combobox') as HTMLTextAreaElement).value).toBe('SUM()');
    });
});
