import axios from 'axios';
import { useEffect } from 'react';

import { useDebouncedValue } from '@/hooks/useDebouncedValue';
import { evaluateExpression } from '@/lib/formula';
import { useFormulaEditorStore } from '@/stores/formulaEditorStore';
import type { FormulaError } from '@/types';

interface UseFormulaPreviewOptions {
    activityId: number;
    /** The formula being edited, so the server excludes it when resolving references / cycles. */
    excludeFormulaId?: number | null;
}

/** The structured error the Sprint-7 preview endpoint returns when `ok` is false. */
interface PreviewErrorResponse {
    ok: boolean;
    error?: { type: FormulaError['type']; message: string; reference?: string; cyclePath?: number[] };
}

/**
 * Drives the live preview from the store's expression + samples:
 *
 *   - instantly re-runs the local mathjs wrapper (result + syntax errors) on every change;
 *   - after a 300 ms pause, asks the server's preview endpoint to resolve references and detect
 *     cycles — things the local layer cannot know — and pushes that into `backendError`.
 *
 * Stale responses are ignored (the expression moved on), so the panel never flickers old errors.
 */
export function useFormulaPreview({ activityId, excludeFormulaId = null }: UseFormulaPreviewOptions): void {
    const expression = useFormulaEditorStore((state) => state.expression);
    const sampleValues = useFormulaEditorStore((state) => state.sampleValues);
    const setFrontend = useFormulaEditorStore((state) => state.setFrontend);
    const setBackendError = useFormulaEditorStore((state) => state.setBackendError);

    // Instant local feedback.
    useEffect(() => {
        if (expression.trim() === '') {
            setFrontend(null, null);
            return;
        }
        const outcome = evaluateExpression(expression, sampleValues);
        setFrontend(outcome.ok ? outcome.result : null, outcome.ok ? null : outcome.error);
    }, [expression, sampleValues, setFrontend]);

    // Server validation (references + cycles), debounced.
    const debouncedExpression = useDebouncedValue(expression, 300);

    useEffect(() => {
        if (debouncedExpression.trim() === '') {
            setBackendError(null);
            return;
        }

        let cancelled = false;
        axios
            .post<PreviewErrorResponse>(
                `/structure/activities/${activityId}/calculated-fields/preview`,
                { expression: debouncedExpression, exclude_formula_id: excludeFormulaId },
            )
            .then(({ data }) => {
                if (cancelled) return;
                setBackendError(data.ok || !data.error ? null : toFormulaError(data.error));
            })
            .catch(() => {
                // A network/validation failure of the preview call itself isn't an authoring
                // error — leave the local feedback to stand rather than flag a false problem.
                if (!cancelled) setBackendError(null);
            });

        return () => {
            cancelled = true;
        };
    }, [debouncedExpression, activityId, excludeFormulaId, setBackendError]);
}

function toFormulaError(error: NonNullable<PreviewErrorResponse['error']>): FormulaError {
    switch (error.type) {
        case 'unknown_reference':
            return { type: 'unknown_reference', message: error.message, reference: error.reference ?? '' };
        case 'cycle':
            return { type: 'cycle', message: error.message, cyclePath: error.cyclePath ?? [] };
        default:
            return { type: 'syntax', message: error.message };
    }
}
