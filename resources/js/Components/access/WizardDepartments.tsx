import { router, useForm } from '@inertiajs/react';
import { Building2, Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';

import { EmptyState } from '@/Components/app-shell/EmptyState';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { useConfirm } from '@/Components/ui/confirm';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import type { DepartmentNode } from '@/types';

// Stay on the wizard and keep local UI state; the standalone Departments page reuses the same
// endpoints (which redirect `back()`), so this panel works inside the wizard unchanged.
const VISIT = { preserveScroll: true, preserveState: true } as const;

/**
 * Step 1b — the org's departments (shared across every standard). A lean inline list + add form
 * over the Access module's endpoints; richer management (managers, planned headcount) lives on the
 * standalone Settings → Departments page.
 */
export function WizardDepartments({ departments }: { departments: DepartmentNode[] }) {
    const form = useForm({ name: '', code: '' });
    const confirm = useConfirm();

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/settings/departments', { ...VISIT, onSuccess: () => form.reset() });
    }

    async function destroy(department: DepartmentNode) {
        const ok = await confirm({
            title: 'Delete department',
            description: `Delete "${department.name}"? This cannot be undone.`,
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/settings/departments/${department.id}`, VISIT);
        }
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Departments</CardTitle>
                <p className="mt-1 text-sm text-muted-foreground">
                    Shared across every standard. They scope what each non-admin can access.
                </p>
            </CardHeader>
            <CardContent className="space-y-4">
                {departments.length === 0 ? (
                    <EmptyState
                        icon={Building2}
                        title="No departments yet"
                        description="Add your first department below to start scoping users."
                    />
                ) : (
                    <ul className="divide-y divide-border">
                        {departments.map((department) => (
                            <li key={department.id} className="flex items-center justify-between gap-4 py-2.5">
                                <div className="min-w-0">
                                    <p className="truncate font-medium text-foreground">{department.name}</p>
                                    <p className="truncate font-mono text-xs text-muted-foreground">
                                        {department.code}
                                    </p>
                                </div>
                                <Button variant="ghost" size="sm" onClick={() => destroy(department)}>
                                    <Trash2 />
                                    Delete
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}

                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-end gap-3 border-t border-border pt-4"
                    noValidate
                >
                    <div className="min-w-[160px] flex-1 space-y-1.5">
                        <Label htmlFor="dept-name">Name</Label>
                        <Input
                            id="dept-name"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            placeholder="Quality Management"
                            aria-invalid={Boolean(form.errors.name)}
                        />
                        {form.errors.name && <p className="text-xs text-destructive">{form.errors.name}</p>}
                    </div>
                    <div className="w-32 space-y-1.5">
                        <Label htmlFor="dept-code">Code</Label>
                        <Input
                            id="dept-code"
                            value={form.data.code}
                            onChange={(e) => form.setData('code', e.target.value)}
                            placeholder="QM-02"
                            className="font-mono"
                            aria-invalid={Boolean(form.errors.code)}
                        />
                        {form.errors.code && <p className="text-xs text-destructive">{form.errors.code}</p>}
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        <Plus />
                        Add
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}
