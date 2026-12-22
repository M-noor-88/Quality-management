import { create } from 'zustand';

import { slugifyTechnicalName } from '@/lib/fields';
import type { FormulaError, OutputType } from '@/types';

/**
 * One Zustand store per feature (Arch §10.3) — the formula editor's transient state: the draft
 * expression + metadata, the what-if sample values, and the two error channels (instant local
 * `frontendError` from the mathjs wrapper, debounced `backendError` from the preview endpoint)
 * plus the local `previewResult`. The drawer `reset()`s it on open (create or edit).
 *
 * The technical name auto-slugs from the display name until the author edits it by hand
 * (`technicalNameDirty`); when editing an existing field the name is fixed, so it starts dirty.
 */
interface FormulaEditorSeed {
    expression: string;
    displayName: string;
    technicalName: string;
    outputType: OutputType;
    /** True when editing an existing field — its technical name is immutable. */
    technicalNameLocked: boolean;
}

interface FormulaEditorState extends FormulaEditorSeed {
    technicalNameDirty: boolean;
    sampleValues: Record<string, number | null>;
    previewResult: number | null;
    frontendError: FormulaError | null;
    backendError: FormulaError | null;

    reset: (seed: FormulaEditorSeed) => void;
    setExpression: (expression: string) => void;
    setDisplayName: (displayName: string) => void;
    setTechnicalName: (technicalName: string) => void;
    setOutputType: (outputType: OutputType) => void;
    setSampleValue: (name: string, value: number | null) => void;
    setFrontend: (result: number | null, error: FormulaError | null) => void;
    setBackendError: (error: FormulaError | null) => void;
}

export const useFormulaEditorStore = create<FormulaEditorState>((set) => ({
    expression: '',
    displayName: '',
    technicalName: '',
    outputType: 'number',
    technicalNameLocked: false,
    technicalNameDirty: false,
    sampleValues: {},
    previewResult: null,
    frontendError: null,
    backendError: null,

    reset: (seed) =>
        set({
            ...seed,
            // An existing field's name never changes, so treat it as already hand-set.
            technicalNameDirty: seed.technicalNameLocked,
            sampleValues: {},
            previewResult: null,
            frontendError: null,
            backendError: null,
        }),

    setExpression: (expression) => set({ expression }),

    setDisplayName: (displayName) =>
        set((state) =>
            state.technicalNameDirty || state.technicalNameLocked
                ? { displayName }
                : { displayName, technicalName: slugifyTechnicalName(displayName) },
        ),

    setTechnicalName: (technicalName) => set({ technicalName, technicalNameDirty: true }),

    setOutputType: (outputType) => set({ outputType }),

    setSampleValue: (name, value) =>
        set((state) => ({ sampleValues: { ...state.sampleValues, [name]: value } })),

    setFrontend: (previewResult, frontendError) => set({ previewResult, frontendError }),

    setBackendError: (backendError) => set({ backendError }),
}));
