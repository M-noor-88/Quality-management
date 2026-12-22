import { router, useForm } from '@inertiajs/react';
import { Archive, ArchiveRestore, Boxes, Pencil, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';

import { EmptyState } from '@/Components/app-shell/EmptyState';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/Components/ui/sheet';
import type { ManagementSystemNode } from '@/types';

interface ManagementSystemsPanelProps {
    managementSystems: ManagementSystemNode[];
    /** The central standards catalog (active names) — the source for the standard dropdown. */
    standards: string[];
}

// Inertia options used by every mutation: stay put and preserve local UI state (selected
// dimension, open sheets) so the panel works the same inside the wizard and standalone.
const VISIT = { preserveScroll: true, preserveState: true } as const;

const SELECT =
    'h-9 w-full rounded-md border border-input bg-card px-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

/**
 * Step 1a — the org's management systems / standards (IMS, D8). Admin-only at the route
 * level; this only renders the controls. The standard is chosen from the central catalog
 * (maintained by the platform super admin), not typed — so the portfolio view stays clean.
 */
export function ManagementSystemsPanel({
    managementSystems,
    standards,
}: ManagementSystemsPanelProps) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<ManagementSystemNode | null>(null);

    const form = useForm<{ name: string; standard_code: string; description: string }>({
        name: '',
        standard_code: '',
        description: '',
    });

    function openCreate() {
        form.reset();
        form.clearErrors();
        setEditing(null);
        setOpen(true);
    }

    function openEdit(ms: ManagementSystemNode) {
        form.setData({
            name: ms.name,
            standard_code: ms.standardCode,
            description: ms.description ?? '',
        });
        form.clearErrors();
        setEditing(ms);
        setOpen(true);
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        const options = { ...VISIT, onSuccess: () => setOpen(false) };
        if (editing) {
            form.put(`/structure/management-systems/${editing.id}`, options);
        } else {
            form.post('/structure/management-systems', options);
        }
    }

    function archive(ms: ManagementSystemNode) {
        const action = ms.status === 'archived' ? 'activate' : 'archive';
        router.post(`/structure/management-systems/${ms.id}/${action}`, {}, VISIT);
    }

    // When editing an MS whose (possibly legacy) standard is no longer in the catalog, keep it as an
    // option so the value still shows — picking a new one must come from the catalog.
    const current = form.data.standard_code;
    const standardOptions =
        current && !standards.includes(current) ? [current, ...standards] : standards;

    return (
        <Card>
            <CardHeader className="flex-row items-center justify-between">
                <div>
                    <CardTitle>Management systems</CardTitle>
                    <p className="mt-1 text-sm text-muted-foreground">
                        The standards this organization runs. Departments are shared across all of
                        them.
                    </p>
                </div>
                <Button onClick={openCreate}>
                    <Plus />
                    Add standard
                </Button>
            </CardHeader>
            <CardContent>
                {managementSystems.length === 0 ? (
                    <EmptyState
                        icon={Boxes}
                        title="No management systems yet"
                        description="Add a standard such as ISO 9001 to begin building its compliance tree."
                        action={<Button onClick={openCreate}>Add standard</Button>}
                    />
                ) : (
                    <ul className="divide-y divide-border">
                        {managementSystems.map((ms) => (
                            <li
                                key={ms.id}
                                className="flex items-center justify-between gap-4 py-3"
                            >
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <p className="truncate font-medium text-foreground">
                                            {ms.name}
                                        </p>
                                        <Badge
                                            variant={ms.status === 'active' ? 'success' : 'neutral'}
                                        >
                                            {ms.status}
                                        </Badge>
                                    </div>
                                    <p className="truncate font-mono text-xs text-muted-foreground">
                                        {ms.standardCode}
                                    </p>
                                </div>
                                <div className="flex shrink-0 gap-1">
                                    <Button variant="ghost" size="sm" onClick={() => openEdit(ms)}>
                                        <Pencil />
                                        Edit
                                    </Button>
                                    <Button variant="ghost" size="sm" onClick={() => archive(ms)}>
                                        {ms.status === 'archived' ? (
                                            <ArchiveRestore />
                                        ) : (
                                            <Archive />
                                        )}
                                        {ms.status === 'archived' ? 'Reactivate' : 'Archive'}
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>

            <Sheet open={open} onOpenChange={setOpen}>
                <SheetContent>
                    <SheetHeader>
                        <SheetTitle>{editing ? 'Edit standard' : 'New standard'}</SheetTitle>
                        <SheetDescription>
                            A management system groups the processes and activities for one
                            standard.
                        </SheetDescription>
                    </SheetHeader>

                    <form onSubmit={submit} className="space-y-4 px-4" noValidate>
                        <div className="space-y-1.5">
                            <Label htmlFor="ms-name">Name</Label>
                            <Input
                                id="ms-name"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                placeholder="ISO 9001 — Quality"
                                aria-invalid={Boolean(form.errors.name)}
                            />
                            {form.errors.name && (
                                <p className="text-xs text-destructive">{form.errors.name}</p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="ms-code">Standard</Label>
                            <select
                                id="ms-code"
                                className={SELECT}
                                value={form.data.standard_code}
                                onChange={(e) => form.setData('standard_code', e.target.value)}
                                aria-invalid={Boolean(form.errors.standard_code)}
                            >
                                <option value="">Select a standard…</option>
                                {standardOptions.map((standard) => (
                                    <option key={standard} value={standard}>
                                        {standard}
                                    </option>
                                ))}
                            </select>
                            {form.errors.standard_code && (
                                <p className="text-xs text-destructive">
                                    {form.errors.standard_code}
                                </p>
                            )}
                            {standards.length === 0 && (
                                <p className="text-xs text-muted-foreground">
                                    No standards available yet — ask your QMS administrator to add
                                    one.
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="ms-description">Description (optional)</Label>
                            <textarea
                                id="ms-description"
                                value={form.data.description}
                                onChange={(e) => form.setData('description', e.target.value)}
                                rows={3}
                                className="flex w-full rounded-md border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                            />
                        </div>

                        <SheetFooter>
                            <Button type="submit" disabled={form.processing}>
                                {editing ? 'Save changes' : 'Add standard'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>
        </Card>
    );
}
