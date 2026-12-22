import { router } from '@inertiajs/react';
import { Lock, ListChecks, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { FieldEditor } from '@/Components/forms/FieldEditor';
import { SortableList } from '@/Components/structure/SortableList';
import { EmptyState } from '@/Components/app-shell/EmptyState';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { useConfirm } from '@/Components/ui/confirm';
import { FIELD_TYPES } from '@/lib/fields';
import type { FieldNode } from '@/types';

interface FieldManagerProps {
    activityId: number;
    fields: FieldNode[];
}

const VISIT = { preserveScroll: true, preserveState: true } as const;

const TYPE_LABEL: Record<string, string> = Object.fromEntries(FIELD_TYPES.map((t) => [t.value, t.label]));

const FLAGS: { key: keyof FieldNode; label: string }[] = [
    { key: 'isRequired', label: 'Required' },
    { key: 'requiresEvidence', label: 'Evidence' },
    { key: 'showInDashboard', label: 'Dashboard' },
    { key: 'showInReport', label: 'Report' },
];

/**
 * Lists an activity's fields with dnd reorder, and drives the FieldEditor. Mutations redirect
 * back, so the server-rendered field list is the source of truth.
 */
export function FieldManager({ activityId, fields }: FieldManagerProps) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<FieldNode | null>(null);
    // Bump on each open so the editor remounts fresh and re-seeds from the target field.
    const [editorKey, setEditorKey] = useState(0);
    const confirm = useConfirm();

    const sorted = [...fields].sort((a, b) => a.sortOrder - b.sortOrder);

    function openCreate() {
        setEditing(null);
        setEditorKey((k) => k + 1);
        setOpen(true);
    }

    function openEdit(field: FieldNode) {
        setEditing(field);
        setEditorKey((k) => k + 1);
        setOpen(true);
    }

    async function destroy(field: FieldNode) {
        const description = field.hasValues
            ? `Delete "${field.name}"? It has saved data, which will also be deleted.`
            : `Delete "${field.name}"? This cannot be undone.`;
        const ok = await confirm({
            title: 'Delete field',
            description,
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/structure/fields/${field.id}`, VISIT);
        }
    }

    function reorder(orderedIds: number[]) {
        router.post('/structure/fields/reorder', { activity_id: activityId, ordered_ids: orderedIds }, VISIT);
    }

    return (
        <div className="space-y-3">
            <div className="flex items-center justify-between">
                <p className="text-sm text-muted-foreground">
                    {sorted.length} field{sorted.length === 1 ? '' : 's'}
                </p>
                <Button size="sm" onClick={openCreate}>
                    <Plus />
                    Add field
                </Button>
            </div>

            {sorted.length === 0 ? (
                <EmptyState
                    icon={ListChecks}
                    title="No fields yet"
                    description="Add the fields users will fill in for this activity."
                    action={<Button onClick={openCreate}>Add field</Button>}
                />
            ) : (
                <SortableList
                    items={sorted}
                    onReorder={reorder}
                    handleLabel="Reorder field"
                    renderItem={(field) => (
                        <div className="flex items-center justify-between gap-3 py-1">
                            <div className="min-w-0">
                                <p className="flex items-center gap-1.5 truncate text-sm font-medium text-foreground">
                                    {field.name}
                                    {field.hasValues && (
                                        <Lock className="size-3 text-muted-foreground" aria-label="Type locked" />
                                    )}
                                </p>
                                <p className="truncate font-mono text-xs text-muted-foreground">
                                    {field.technicalName} · {TYPE_LABEL[field.type] ?? field.type}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-1">
                                <div className="mr-1 hidden gap-1 sm:flex">
                                    {FLAGS.filter((flag) => field[flag.key]).map((flag) => (
                                        <Badge key={flag.label} variant="neutral">
                                            {flag.label}
                                        </Badge>
                                    ))}
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Edit field"
                                    onClick={() => openEdit(field)}
                                >
                                    <Pencil className="size-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Delete field"
                                    onClick={() => destroy(field)}
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </div>
                        </div>
                    )}
                />
            )}

            <FieldEditor
                key={editorKey}
                open={open}
                onOpenChange={setOpen}
                activityId={activityId}
                field={editing}
            />
        </div>
    );
}
