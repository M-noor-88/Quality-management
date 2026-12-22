import { useId } from 'react';

import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { collectIdentifiers, formatResult } from '@/lib/formula';
import { useFormulaEditorStore } from '@/stores/formulaEditorStore';

const OUTPUT_LABEL: Record<string, string> = {
    number: 'Number',
    percentage: 'Percentage',
    currency: 'Currency',
};

/**
 * Live, gradient-free preview: the result of the current expression against the what-if sample
 * values, plus one numeric input per identifier the expression actually references. Editing a
 * sample re-runs the preview through the store (useFormulaPreview reacts to sampleValues).
 */
export function FormulaPreview() {
    const expression = useFormulaEditorStore((state) => state.expression);
    const outputType = useFormulaEditorStore((state) => state.outputType);
    const previewResult = useFormulaEditorStore((state) => state.previewResult);
    const sampleValues = useFormulaEditorStore((state) => state.sampleValues);
    const setSampleValue = useFormulaEditorStore((state) => state.setSampleValue);

    const baseId = useId();
    const identifiers = collectIdentifiers(expression);
    const hasExpression = expression.trim() !== '';

    return (
        <div className="space-y-4">
            <div className="rounded-lg border border-border bg-muted/30 p-4">
                <p className="text-xs uppercase tracking-wide text-muted-foreground">Result</p>
                <p className="mt-1 font-mono text-2xl font-semibold tabular-nums text-foreground">
                    {hasExpression ? formatResult(previewResult, outputType) : '—'}
                </p>
                <p className="mt-1 text-xs text-muted-foreground">{OUTPUT_LABEL[outputType]}</p>
            </div>

            {hasExpression ? (
                identifiers.length > 0 ? (
                    <div className="space-y-3">
                        <p className="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                            What-if sample values
                        </p>
                        {identifiers.map((name) => {
                            const value = sampleValues[name];
                            return (
                                <div key={name} className="grid grid-cols-[minmax(0,1fr)_8rem] items-center gap-3">
                                    <Label htmlFor={`${baseId}-${name}`} className="truncate font-mono text-xs">
                                        {name}
                                    </Label>
                                    <Input
                                        id={`${baseId}-${name}`}
                                        type="number"
                                        inputMode="decimal"
                                        value={value === null || value === undefined ? '' : String(value)}
                                        onChange={(e) =>
                                            setSampleValue(name, e.target.value === '' ? null : Number(e.target.value))
                                        }
                                        placeholder="0"
                                    />
                                </div>
                            );
                        })}
                    </div>
                ) : (
                    <p className="text-xs text-muted-foreground">
                        This formula has no field references — the result is constant.
                    </p>
                )
            ) : (
                <p className="text-xs text-muted-foreground">
                    Start typing an expression to see a live result.
                </p>
            )}
        </div>
    );
}
