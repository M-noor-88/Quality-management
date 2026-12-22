import { ArrowRight, AlertCircle } from 'lucide-react';

import { Badge } from '@/Components/ui/badge';
import { suggestIdentifiers } from '@/lib/formula';
import { useFormulaEditorStore } from '@/stores/formulaEditorStore';

interface FormulaErrorDisplayProps {
    /** Field + calc technical names, for "did you mean" suggestions on an unknown reference. */
    knownNames: string[];
    /** Calculated-field id → name, to render a cycle path with friendly labels. */
    calcLabelById: Record<number, string>;
    /** The formula being authored — labels its own node (id 0 when new) in a cycle path. */
    draftLabel: string;
    draftId?: number | null;
}

function escapeRegExp(value: string): string {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/**
 * Renders the active authoring error (the server's reference/cycle check wins over the local
 * syntax check). Three shapes, one panel:
 *   - syntax → the message;
 *   - unknown reference → the message + up to 3 clickable "did you mean" chips that rewrite the
 *     mistyped identifier in place;
 *   - circular reference → the cycle rendered as labelled badges joined by arrows.
 */
export function FormulaErrorDisplay({ knownNames, calcLabelById, draftLabel, draftId }: FormulaErrorDisplayProps) {
    const expression = useFormulaEditorStore((state) => state.expression);
    const setExpression = useFormulaEditorStore((state) => state.setExpression);
    const frontendError = useFormulaEditorStore((state) => state.frontendError);
    const backendError = useFormulaEditorStore((state) => state.backendError);

    const error = backendError ?? frontendError;
    if (!error) return null;

    function applySuggestion(reference: string, suggestion: string) {
        const pattern = new RegExp(`\\b${escapeRegExp(reference)}\\b`, 'g');
        setExpression(expression.replace(pattern, suggestion));
    }

    function labelFor(id: number): string {
        if (id === 0 || id === draftId) return draftLabel || 'this formula';
        return calcLabelById[id] ?? `#${id}`;
    }

    return (
        <div className="space-y-2 rounded-md border border-destructive/40 bg-destructive/5 p-3" role="alert">
            <p className="flex items-start gap-2 text-sm text-destructive">
                <AlertCircle className="mt-0.5 size-4 shrink-0" aria-hidden />
                <span>{error.message}</span>
            </p>

            {error.type === 'unknown_reference' && (
                <Suggestions
                    reference={error.reference}
                    knownNames={knownNames}
                    onPick={(suggestion) => applySuggestion(error.reference, suggestion)}
                />
            )}

            {error.type === 'cycle' && error.cyclePath.length > 0 && (
                <div className="flex flex-wrap items-center gap-1.5 pl-6">
                    {error.cyclePath.map((id, index) => (
                        <span key={`${id}-${index}`} className="flex items-center gap-1.5">
                            {index > 0 && <ArrowRight className="size-3 text-muted-foreground" aria-hidden />}
                            <Badge variant="destructive">{labelFor(id)}</Badge>
                        </span>
                    ))}
                </div>
            )}
        </div>
    );
}

function Suggestions({
    reference,
    knownNames,
    onPick,
}: {
    reference: string;
    knownNames: string[];
    onPick: (suggestion: string) => void;
}) {
    const suggestions = suggestIdentifiers(reference, knownNames);
    if (suggestions.length === 0) return null;

    return (
        <div className="flex flex-wrap items-center gap-1.5 pl-6">
            <span className="text-xs text-muted-foreground">Did you mean</span>
            {suggestions.map((suggestion) => (
                <button
                    key={suggestion}
                    type="button"
                    onClick={() => onPick(suggestion)}
                    className="rounded-md bg-muted px-2 py-0.5 font-mono text-xs text-foreground hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    {suggestion}
                </button>
            ))}
        </div>
    );
}
