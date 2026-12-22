import { CheckCircle2, Circle, XCircle } from 'lucide-react';
import { type KeyboardEvent, useEffect, useId, useRef, useState } from 'react';

import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Label } from '@/Components/ui/label';
import { cn } from '@/lib/utils';
import { useFormulaEditorStore } from '@/stores/formulaEditorStore';
import type { FormulaIdentifier } from '@/types';

interface FormulaEditorProps {
    /** Fields + other calculated fields of the activity (the one being edited already excluded). */
    identifiers: FormulaIdentifier[];
}

/** Toolbar inserts: the caret lands `caretOffset` chars into the inserted snippet. */
const TOOLBAR: { label: string; snippet: string; caretOffset: number }[] = [
    { label: 'SUM', snippet: 'SUM()', caretOffset: 4 },
    { label: 'AVG', snippet: 'AVG()', caretOffset: 4 },
    { label: 'MIN', snippet: 'MIN()', caretOffset: 4 },
    { label: 'MAX', snippet: 'MAX()', caretOffset: 4 },
    { label: 'COUNT', snippet: 'COUNT()', caretOffset: 6 },
    { label: 'IF', snippet: 'IF(, , )', caretOffset: 3 },
    { label: '( )', snippet: '()', caretOffset: 1 },
];

const MIN_INLINE_CHARS = 3;
const MAX_SUGGESTIONS = 8;

interface ActiveToken {
    start: number;
    query: string;
    mention: boolean;
}

/** The identifier token immediately left of the caret: `@…` (any length) or a bare word ≥3 chars. */
function activeToken(value: string, caret: number): ActiveToken | null {
    const match = value.slice(0, caret).match(/(@?)([A-Za-z_][A-Za-z0-9_]*)?$/);
    if (!match) return null;

    const mention = match[1] === '@';
    const query = match[2] ?? '';
    const start = caret - match[0].length;

    if (mention) return { start, query, mention };
    if (query.length >= MIN_INLINE_CHARS) return { start, query, mention };
    return null;
}

/**
 * The formula expression editor: a monospace textarea, a template toolbar that inserts at the
 * caret, and identifier autocomplete (`@`-mention or a 3-char inline match) over the activity's
 * fields + calculated fields, keyboard-navigable. A validation icon reflects the live result.
 */
export function FormulaEditor({ identifiers }: FormulaEditorProps) {
    const expression = useFormulaEditorStore((state) => state.expression);
    const setExpression = useFormulaEditorStore((state) => state.setExpression);
    const frontendError = useFormulaEditorStore((state) => state.frontendError);
    const backendError = useFormulaEditorStore((state) => state.backendError);

    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const pendingCaret = useRef<number | null>(null);
    const listboxId = useId();

    const [token, setToken] = useState<ActiveToken | null>(null);
    const [activeIndex, setActiveIndex] = useState(0);

    const suggestions = token
        ? identifiers
              .filter((item) => item.technicalName.toLowerCase().includes(token.query.toLowerCase()))
              .slice(0, MAX_SUGGESTIONS)
        : [];
    const open = suggestions.length > 0;

    // Apply a queued caret position after the controlled value re-renders.
    useEffect(() => {
        if (pendingCaret.current !== null && textareaRef.current) {
            const at = pendingCaret.current;
            pendingCaret.current = null;
            textareaRef.current.focus();
            textareaRef.current.setSelectionRange(at, at);
        }
    }, [expression]);

    function refreshToken() {
        const el = textareaRef.current;
        if (!el) return;
        setToken(activeToken(el.value, el.selectionStart ?? el.value.length));
        setActiveIndex(0);
    }

    function applyChange(next: string, caret: number) {
        pendingCaret.current = caret;
        setExpression(next);
    }

    function insertSnippet(snippet: string, caretOffset: number) {
        const el = textareaRef.current;
        const at = el?.selectionStart ?? expression.length;
        const next = expression.slice(0, at) + snippet + expression.slice(at);
        applyChange(next, at + caretOffset);
        setToken(null);
    }

    function choose(technicalName: string) {
        const el = textareaRef.current;
        if (!el || !token) return;
        const caret = el.selectionStart ?? expression.length;
        const before = expression.slice(0, token.start);
        const after = expression.slice(caret);
        applyChange(before + technicalName + after, before.length + technicalName.length);
        setToken(null);
    }

    function onKeyDown(event: KeyboardEvent<HTMLTextAreaElement>) {
        if (!open) return;
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActiveIndex((index) => (index + 1) % suggestions.length);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActiveIndex((index) => (index - 1 + suggestions.length) % suggestions.length);
        } else if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();
            choose(suggestions[activeIndex].technicalName);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            setToken(null);
        }
    }

    const error = backendError ?? frontendError;
    const status = expression.trim() === '' ? 'neutral' : error ? 'invalid' : 'valid';

    return (
        <div className="space-y-2">
            <div className="flex items-center justify-between">
                <Label htmlFor="formula-expression">Expression</Label>
                <StatusIcon status={status} />
            </div>

            <div className="flex flex-wrap gap-1">
                {TOOLBAR.map((item) => (
                    <Button
                        key={item.label}
                        type="button"
                        variant="outline"
                        size="sm"
                        className="h-7 font-mono text-xs"
                        onClick={() => insertSnippet(item.snippet, item.caretOffset)}
                    >
                        {item.label}
                    </Button>
                ))}
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="h-7 font-mono text-xs"
                    aria-label="Insert a field reference"
                    onClick={() => insertSnippet('@', 1)}
                >
                    @
                </Button>
            </div>

            <div className="relative">
                <textarea
                    ref={textareaRef}
                    id="formula-expression"
                    value={expression}
                    spellCheck={false}
                    rows={3}
                    role="combobox"
                    aria-expanded={open}
                    aria-controls={listboxId}
                    aria-autocomplete="list"
                    placeholder="(closed / total) * 100"
                    onChange={(e) => {
                        setExpression(e.target.value);
                        pendingCaret.current = null;
                        setToken(activeToken(e.target.value, e.target.selectionStart ?? e.target.value.length));
                        setActiveIndex(0);
                    }}
                    onKeyDown={onKeyDown}
                    onClick={refreshToken}
                    onBlur={() => window.setTimeout(() => setToken(null), 120)}
                    className="flex min-h-[72px] w-full rounded-md border border-input bg-card px-3 py-2 font-mono text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                />

                {open && (
                    <ul
                        id={listboxId}
                        role="listbox"
                        className="absolute z-10 mt-1 max-h-56 w-full overflow-auto rounded-md border border-border bg-popover p-1 shadow-sm"
                    >
                        {suggestions.map((item, index) => (
                            <li key={item.technicalName} role="option" aria-selected={index === activeIndex}>
                                <button
                                    type="button"
                                    // Keep the textarea focused; commit on mousedown before blur fires.
                                    onMouseDown={(e) => {
                                        e.preventDefault();
                                        choose(item.technicalName);
                                    }}
                                    className={cn(
                                        'flex w-full items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-left text-sm',
                                        index === activeIndex ? 'bg-accent text-accent-foreground' : 'hover:bg-accent',
                                    )}
                                >
                                    <span className="truncate font-mono text-xs">{item.technicalName}</span>
                                    <Badge variant={item.kind === 'field' ? 'neutral' : 'info'}>
                                        {item.kind === 'field' ? 'Field' : 'KPI'}
                                    </Badge>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <p className="text-xs text-muted-foreground">
                Reference fields by their technical name. Type <code className="font-mono">@</code> or 3+ letters to autocomplete.
            </p>
        </div>
    );
}

function StatusIcon({ status }: { status: 'neutral' | 'valid' | 'invalid' }) {
    if (status === 'valid') {
        return <CheckCircle2 className="size-4 text-success" aria-label="Valid formula" />;
    }
    if (status === 'invalid') {
        return <XCircle className="size-4 text-destructive" aria-label="Invalid formula" />;
    }
    return <Circle className="size-4 text-muted-foreground" aria-label="No formula yet" />;
}
