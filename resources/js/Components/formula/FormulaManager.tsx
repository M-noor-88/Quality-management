import { router } from '@inertiajs/react';
import { FunctionSquare, Pencil, Plus, Trash2 } from 'lucide-react';
import { lazy, Suspense, useState } from 'react';

import { EmptyState } from '@/Components/app-shell/EmptyState';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useConfirm } from '@/Components/ui/confirm';
import type { CalculatedFieldNode, FieldNode, FormulaIdentifier } from '@/types';

// Lazily loaded so mathjs (its own Vite chunk) is fetched only when the drawer first opens,
// never on the activity page's initial render (Arch §10.4 budget).
const FormulaDrawer = lazy(() =>
    import('@/Components/formula/FormulaDrawer').then((module) => ({ default: module.FormulaDrawer })),
);

interface FormulaManagerProps {
    activityId: number;
    fields: FieldNode[];
    calculatedFields: CalculatedFieldNode[];
}

const VISIT = { preserveScroll: true, preserveState: true } as const;

const OUTPUT_LABEL: Record<string, string> = {
    number: 'Number',
    percentage: 'Percentage',
    currency: 'Currency',
};

/**
 * Lists an activity's calculated fields and drives the (lazy) FormulaDrawer. Mutations redirect
 * back, so the server-rendered list stays the source of truth. Autocomplete candidates and the
 * cycle-path label map are derived from the activity's fields + calc fields here, once.
 */
export function FormulaManager({ activityId, fields, calculatedFields }: FormulaManagerProps) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<CalculatedFieldNode | null>(null);
    const [drawerKey, setDrawerKey] = useState(0);
    const confirm = useConfirm();

    const sorted = [...calculatedFields].sort((a, b) => a.name.localeCompare(b.name));

    const knownNames = [
        ...fields.map((f) => f.technicalName),
        ...calculatedFields.map((c) => c.technicalName),
    ];
    const calcLabelById = Object.fromEntries(calculatedFields.map((c) => [c.id, c.name]));

    // Autocomplete candidates, excluding the field being edited so it can't reference itself.
    function identifiersFor(excludeId: number | null): FormulaIdentifier[] {
        return [
            ...fields.map((f) => ({ technicalName: f.technicalName, label: f.name, kind: 'field' as const })),
            ...calculatedFields
                .filter((c) => c.id !== excludeId)
                .map((c) => ({ technicalName: c.technicalName, label: c.name, kind: 'calculated_field' as const })),
        ];
    }

    function openDrawer(field: CalculatedFieldNode | null) {
        setEditing(field);
        setDrawerKey((key) => key + 1);
        setOpen(true);
    }

    async function destroy(field: CalculatedFieldNode) {
        const ok = await confirm({
            title: 'Delete calculated field',
            description: `Delete "${field.name}"? Formulas that reference it will stop working.`,
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/structure/calculated-fields/${field.id}`, VISIT);
        }
    }

    return (
        <div className="space-y-3">
            <div className="flex items-center justify-between">
                <p className="text-sm text-muted-foreground">
                    {sorted.length} calculated field{sorted.length === 1 ? '' : 's'}
                </p>
                <Button size="sm" onClick={() => openDrawer(null)}>
                    <Plus />
                    Add calculated field
                </Button>
            </div>

            {sorted.length === 0 ? (
                <EmptyState
                    icon={FunctionSquare}
                    title="No calculated fields yet"
                    description="Define a KPI from this activity's fields — e.g. Closure Rate = (closed / total) * 100."
                    action={<Button onClick={() => openDrawer(null)}>Add calculated field</Button>}
                />
            ) : (
                <ul className="divide-y divide-border rounded-md border border-border">
                    {sorted.map((field) => (
                        <li key={field.id} className="flex items-center justify-between gap-3 px-3 py-2">
                            <div className="min-w-0">
                                <p className="flex items-center gap-1.5 truncate text-sm font-medium text-foreground">
                                    {field.name}
                                    <Badge variant="info">{OUTPUT_LABEL[field.outputType]}</Badge>
                                </p>
                                <p className="truncate font-mono text-xs text-muted-foreground">
                                    {field.technicalName} = {field.expression}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-1">
                                <Button variant="ghost" size="icon" aria-label="Edit calculated field" onClick={() => openDrawer(field)}>
                                    <Pencil className="size-4" />
                                </Button>
                                <Button variant="ghost" size="icon" aria-label="Delete calculated field" onClick={() => destroy(field)}>
                                    <Trash2 className="size-4" />
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            {open && (
                <Suspense fallback={null}>
                    <FormulaDrawer
                        key={drawerKey}
                        open={open}
                        onOpenChange={setOpen}
                        activityId={activityId}
                        field={editing}
                        identifiers={identifiersFor(editing?.id ?? null)}
                        knownNames={knownNames}
                        calcLabelById={calcLabelById}
                    />
                </Suspense>
            )}
        </div>
    );
}
