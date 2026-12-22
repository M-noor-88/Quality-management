import { router } from '@inertiajs/react';
import { useLayoutEffect, useState } from 'react';

import { FormulaEditor } from '@/Components/formula/FormulaEditor';
import { FormulaErrorDisplay } from '@/Components/formula/FormulaErrorDisplay';
import { FormulaPreview } from '@/Components/formula/FormulaPreview';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import { useFormulaPreview } from '@/hooks/useFormulaPreview';
import { parseBackendError } from '@/lib/formula';
import { useFormulaEditorStore } from '@/stores/formulaEditorStore';
import type { CalculatedFieldNode, FormulaIdentifier, OutputType } from '@/types';

interface FormulaDrawerProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    activityId: number;
    /** The calculated field being edited, or null to create one. */
    field: CalculatedFieldNode | null;
    /** Fields + other calc fields for autocomplete (the edited field already excluded). */
    identifiers: FormulaIdentifier[];
    /** All field + calc technical names (for "did you mean" suggestions). */
    knownNames: string[];
    /** Calc id → name, for friendly cycle paths. */
    calcLabelById: Record<number, string>;
}

const OUTPUT_TYPES: { value: OutputType; label: string }[] = [
    { value: 'number', label: 'Number' },
    { value: 'percentage', label: 'Percentage' },
    { value: 'currency', label: 'Currency' },
];

/**
 * The calculated-field authoring drawer: name + output type, then the expression editor and a
 * live preview side-by-side, with the error panel between them. The technical name is a live
 * slug preview — the server assigns the authoritative (disambiguated) value on save (Sprint 7).
 * Seeds the editor store once per open and submits through the Inertia router, mapping a
 * server `expression` error back into the store's structured error.
 */
export function FormulaDrawer({
    open,
    onOpenChange,
    activityId,
    field,
    identifiers,
    knownNames,
    calcLabelById,
}: FormulaDrawerProps) {
    const displayName = useFormulaEditorStore((state) => state.displayName);
    const technicalName = useFormulaEditorStore((state) => state.technicalName);
    const expression = useFormulaEditorStore((state) => state.expression);
    const outputType = useFormulaEditorStore((state) => state.outputType);
    const technicalNameLocked = useFormulaEditorStore((state) => state.technicalNameLocked);
    const setDisplayName = useFormulaEditorStore((state) => state.setDisplayName);
    const setTechnicalName = useFormulaEditorStore((state) => state.setTechnicalName);
    const setOutputType = useFormulaEditorStore((state) => state.setOutputType);
    const setBackendError = useFormulaEditorStore((state) => state.setBackendError);
    const reset = useFormulaEditorStore((state) => state.reset);

    const [nameError, setNameError] = useState<string | null>(null);
    const [technicalNameError, setTechnicalNameError] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);

    // Seed the editor store from the target field before paint. The drawer remounts per open
    // (keyed in FormulaManager), so local state like `nameError` already starts fresh.
    useLayoutEffect(() => {
        reset({
            expression: field?.expression ?? '',
            displayName: field?.name ?? '',
            technicalName: field?.technicalName ?? '',
            outputType: field?.outputType ?? 'number',
            technicalNameLocked: field !== null,
        });
    }, [field, reset]);

    useFormulaPreview({ activityId, excludeFormulaId: field?.id ?? null });

    function submit() {
        setSubmitting(true);
        setNameError(null);
        setTechnicalNameError(null);

        const options = {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => onOpenChange(false),
            onError: (errors: Record<string, string>) => {
                if (errors.expression) setBackendError(parseBackendError(errors.expression));
                if (errors.name) setNameError(errors.name);
                if (errors.technical_name) setTechnicalNameError(errors.technical_name);
            },
            onFinish: () => setSubmitting(false),
        };

        if (field) {
            // A calculated field's technical name is immutable — other formulas reference it.
            router.put(
                `/structure/calculated-fields/${field.id}`,
                { name: displayName, expression, output_type: outputType },
                options,
            );
        } else {
            router.post(
                `/structure/activities/${activityId}/calculated-fields`,
                {
                    name: displayName,
                    // Blank means "slug one for me" — the server owns that fallback.
                    technical_name: technicalName.trim() === '' ? null : technicalName.trim(),
                    expression,
                    output_type: outputType,
                },
                options,
            );
        }
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent className="w-full overflow-y-auto sm:max-w-3xl">
                <SheetHeader>
                    <SheetTitle>{field ? 'Edit calculated field' : 'New calculated field'}</SheetTitle>
                    <SheetDescription>
                        Define a KPI from this activity&apos;s fields. The result previews live as you type.
                    </SheetDescription>
                </SheetHeader>

                <div className="space-y-5 px-4 pb-6">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="formula-name">Name</Label>
                            <Input
                                id="formula-name"
                                value={displayName}
                                onChange={(e) => setDisplayName(e.target.value)}
                                placeholder="Closure Rate"
                                aria-invalid={Boolean(nameError)}
                            />
                            {nameError && <p className="text-xs text-destructive">{nameError}</p>}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="formula-technical-name">Technical name</Label>
                            <Input
                                id="formula-technical-name"
                                className="font-mono"
                                value={technicalName}
                                disabled={technicalNameLocked}
                                onChange={(e) => setTechnicalName(e.target.value)}
                                placeholder="closure_rate"
                                aria-invalid={Boolean(technicalNameError)}
                            />
                            {technicalNameError ? (
                                <p className="text-xs text-destructive">{technicalNameError}</p>
                            ) : (
                                <p className="text-xs text-muted-foreground">
                                    {technicalNameLocked
                                        ? 'Fixed after creation — other formulas reference this KPI by it.'
                                        : 'What other formulas type after @. Lowercase letters, digits and underscores.'}
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="formula-output">Output type</Label>
                            <select
                                id="formula-output"
                                value={outputType}
                                onChange={(e) => setOutputType(e.target.value as OutputType)}
                                className="flex h-9 w-full rounded-md border border-input bg-card px-3 py-1 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                            >
                                {OUTPUT_TYPES.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="grid gap-5 lg:grid-cols-2">
                        <div className="space-y-3">
                            <FormulaEditor identifiers={identifiers} />
                            <FormulaErrorDisplay
                                knownNames={knownNames}
                                calcLabelById={calcLabelById}
                                draftLabel={displayName}
                                draftId={field?.id ?? 0}
                            />
                        </div>
                        <FormulaPreview />
                    </div>

                    <SheetFooter>
                        <Button type="button" onClick={submit} disabled={submitting || displayName.trim() === '' || expression.trim() === ''}>
                            {field ? 'Save changes' : 'Add calculated field'}
                        </Button>
                    </SheetFooter>
                </div>
            </SheetContent>
        </Sheet>
    );
}
