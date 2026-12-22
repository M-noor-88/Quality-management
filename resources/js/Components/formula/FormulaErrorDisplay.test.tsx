import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { useFormulaEditorStore } from '@/stores/formulaEditorStore';

import { FormulaErrorDisplay } from './FormulaErrorDisplay';

const store = () => useFormulaEditorStore.getState();

describe('FormulaErrorDisplay', () => {
    beforeEach(() => {
        useFormulaEditorStore.setState({ expression: '', frontendError: null, backendError: null });
    });

    it('renders a syntax error message', () => {
        useFormulaEditorStore.setState({ frontendError: { type: 'syntax', message: 'Unexpected end of the formula.' } });

        render(<FormulaErrorDisplay knownNames={[]} calcLabelById={{}} draftLabel="X" />);
        expect(screen.getByRole('alert')).toHaveTextContent('Unexpected end of the formula.');
    });

    it('offers a clickable suggestion that rewrites the mistyped identifier', () => {
        useFormulaEditorStore.setState({
            expression: 'closd / total',
            backendError: { type: 'unknown_reference', message: 'Unknown reference "closd".', reference: 'closd' },
        });

        render(<FormulaErrorDisplay knownNames={['closed', 'total']} calcLabelById={{}} draftLabel="X" />);

        const chip = screen.getByRole('button', { name: 'closed' });
        fireEvent.click(chip);

        expect(store().expression).toBe('closed / total');
    });

    it('renders a circular reference path with friendly labels', () => {
        useFormulaEditorStore.setState({
            backendError: { type: 'cycle', message: 'This formula would create a circular reference.', cyclePath: [5, 7, 5] },
        });

        render(<FormulaErrorDisplay knownNames={[]} calcLabelById={{ 5: 'Alpha', 7: 'Beta' }} draftLabel="X" />);

        expect(screen.getAllByText('Alpha')).toHaveLength(2);
        expect(screen.getByText('Beta')).toBeInTheDocument();
    });

    it('labels the draft formula in a cycle path (id 0)', () => {
        useFormulaEditorStore.setState({
            backendError: { type: 'cycle', message: 'cycle', cyclePath: [0, 7, 0] },
        });

        render(<FormulaErrorDisplay knownNames={[]} calcLabelById={{ 7: 'Beta' }} draftLabel="Closure Rate" draftId={0} />);

        expect(screen.getAllByText('Closure Rate')).toHaveLength(2);
    });
});
