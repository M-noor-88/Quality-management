import { beforeEach, describe, expect, it } from 'vitest';

import { parseBackendError } from '@/lib/formula';

import { useFormulaEditorStore } from './formulaEditorStore';

const store = () => useFormulaEditorStore.getState();

function seed(locked = false) {
    store().reset({ expression: '', displayName: '', technicalName: '', outputType: 'number', technicalNameLocked: locked });
}

describe('formulaEditorStore', () => {
    beforeEach(() => seed(false));

    it('auto-slugs the technical name from the display name until edited by hand', () => {
        store().setDisplayName('Closure Rate');
        expect(store().technicalName).toBe('closure_rate');

        store().setTechnicalName('custom_name');
        store().setDisplayName('Something Else');
        expect(store().technicalName).toBe('custom_name'); // no longer auto-slugged
    });

    it('does not auto-slug when the name is locked (editing an existing field)', () => {
        seed(true);
        store().reset({ expression: '(closed/total)*100', displayName: 'Rate', technicalName: 'rate', outputType: 'percentage', technicalNameLocked: true });
        store().setDisplayName('Renamed');
        expect(store().technicalName).toBe('rate');
    });

    it('resets sample values, result and errors on reset', () => {
        store().setSampleValue('closed', 5);
        store().setFrontend(50, null);
        store().setBackendError({ type: 'syntax', message: 'boom' });

        seed(false);
        expect(store().sampleValues).toEqual({});
        expect(store().previewResult).toBeNull();
        expect(store().backendError).toBeNull();
    });

    it('holds a parsed backend error (the submit → store channel)', () => {
        store().setBackendError(parseBackendError('This formula would create a circular reference: 5 → 7 → 5.'));

        const error = store().backendError;
        expect(error?.type).toBe('cycle');
        if (error?.type === 'cycle') expect(error.cyclePath).toEqual([5, 7, 5]);
    });
});
