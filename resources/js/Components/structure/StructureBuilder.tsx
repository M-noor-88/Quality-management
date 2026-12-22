import { Link, router, useForm } from '@inertiajs/react';
import {
    Boxes,
    Building2,
    ListChecks,
    Lock,
    LockOpen,
    Pencil,
    Plus,
    Trash2,
    type LucideIcon,
} from 'lucide-react';
import { type FormEvent, type ReactNode, useState } from 'react';

import { EmptyState } from '@/Components/app-shell/EmptyState';
import { SortableList } from '@/Components/structure/SortableList';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { useConfirm } from '@/Components/ui/confirm';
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
import { cn } from '@/lib/utils';
import type { ActivityNode, DepartmentNode, ManagementSystemNode, ProcessNode } from '@/types';

interface StructureBuilderProps {
    managementSystems: ManagementSystemNode[];
    departments: DepartmentNode[];
    processes: ProcessNode[];
    activities: ActivityNode[];
}

const VISIT = { preserveScroll: true, preserveState: true } as const;

/**
 * Step 2 — the process/activity builder. An IMS dimension selector (management system →
 * department) keeps the admin oriented while building shared-department trees across
 * standards; processes and activities reorder via dnd-kit. Mutations redirect back, so the
 * server props are the source of truth and the tree re-renders fresh.
 */
export function StructureBuilder({
    managementSystems,
    departments,
    processes,
    activities,
}: StructureBuilderProps) {
    const [msPick, setMsPick] = useState<number | null>(null);
    const [deptPick, setDeptPick] = useState<number | null>(null);
    const confirm = useConfirm();

    // Derive the effective selection so a deleted/absent pick falls back to the first option
    // without an effect.
    const selectedMsId =
        msPick !== null && managementSystems.some((m) => m.id === msPick)
            ? msPick
            : (managementSystems[0]?.id ?? null);
    const selectedDeptId =
        deptPick !== null && departments.some((d) => d.id === deptPick)
            ? deptPick
            : (departments[0]?.id ?? null);

    const selectedMs = managementSystems.find((m) => m.id === selectedMsId) ?? null;
    const selectedDept = departments.find((d) => d.id === selectedDeptId) ?? null;

    const groupProcesses = processes
        .filter((p) => p.managementSystemId === selectedMsId && p.departmentId === selectedDeptId)
        .sort((a, b) => a.sortOrder - b.sortOrder);

    const activitiesOf = (processId: number): ActivityNode[] =>
        activities.filter((a) => a.processId === processId).sort((a, b) => a.sortOrder - b.sortOrder);

    // --- Process sheet ---------------------------------------------------------------------
    const [processOpen, setProcessOpen] = useState(false);
    const [editingProcess, setEditingProcess] = useState<ProcessNode | null>(null);
    const processForm = useForm<{
        management_system_id: number | '';
        department_id: number | '';
        name: string;
        code: string;
    }>({ management_system_id: '', department_id: '', name: '', code: '' });

    function openProcessCreate() {
        if (selectedMsId === null || selectedDeptId === null) {
            return;
        }
        processForm.setData({
            management_system_id: selectedMsId,
            department_id: selectedDeptId,
            name: '',
            code: '',
        });
        processForm.clearErrors();
        setEditingProcess(null);
        setProcessOpen(true);
    }

    function openProcessEdit(process: ProcessNode) {
        processForm.setData({
            management_system_id: process.managementSystemId,
            department_id: process.departmentId,
            name: process.name,
            code: process.code,
        });
        processForm.clearErrors();
        setEditingProcess(process);
        setProcessOpen(true);
    }

    function submitProcess(e: FormEvent) {
        e.preventDefault();
        const options = { ...VISIT, onSuccess: () => setProcessOpen(false) };
        if (editingProcess) {
            processForm.put(`/structure/processes/${editingProcess.id}`, options);
        } else {
            processForm.post('/structure/processes', options);
        }
    }

    async function deleteProcess(process: ProcessNode) {
        const ok = await confirm({
            title: 'Delete process',
            description: `Delete process "${process.name}" and all its activities? This cannot be undone.`,
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/structure/processes/${process.id}`, VISIT);
        }
    }

    function reorderProcesses(orderedIds: number[]) {
        if (selectedMsId === null || selectedDeptId === null) {
            return;
        }
        router.post(
            '/structure/processes/reorder',
            { management_system_id: selectedMsId, department_id: selectedDeptId, ordered_ids: orderedIds },
            VISIT,
        );
    }

    // --- Activity sheet --------------------------------------------------------------------
    const [activityOpen, setActivityOpen] = useState(false);
    const [editingActivity, setEditingActivity] = useState<ActivityNode | null>(null);
    const activityForm = useForm<{ process_id: number | ''; name: string; code: string }>({
        process_id: '',
        name: '',
        code: '',
    });

    function openActivityCreate(processId: number) {
        activityForm.setData({ process_id: processId, name: '', code: '' });
        activityForm.clearErrors();
        setEditingActivity(null);
        setActivityOpen(true);
    }

    function openActivityEdit(activity: ActivityNode) {
        activityForm.setData({ process_id: activity.processId, name: activity.name, code: activity.code });
        activityForm.clearErrors();
        setEditingActivity(activity);
        setActivityOpen(true);
    }

    function submitActivity(e: FormEvent) {
        e.preventDefault();
        const options = { ...VISIT, onSuccess: () => setActivityOpen(false) };
        if (editingActivity) {
            activityForm.put(`/structure/activities/${editingActivity.id}`, options);
        } else {
            activityForm.post('/structure/activities', options);
        }
    }

    async function deleteActivity(activity: ActivityNode) {
        const ok = await confirm({
            title: 'Delete activity',
            description: `Delete activity "${activity.name}"? This cannot be undone.`,
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/structure/activities/${activity.id}`, VISIT);
        }
    }

    function toggleActivity(activity: ActivityNode) {
        const action = activity.status === 'closed' ? 'reopen' : 'close';
        router.post(`/structure/activities/${activity.id}/${action}`, {}, VISIT);
    }

    function reorderActivities(processId: number, orderedIds: number[]) {
        router.post('/structure/activities/reorder', { process_id: processId, ordered_ids: orderedIds }, VISIT);
    }

    if (managementSystems.length === 0 || departments.length === 0) {
        return (
            <Card>
                <CardContent className="pt-6">
                    <EmptyState
                        icon={Boxes}
                        title="Set up the dimensions first"
                        description={
                            managementSystems.length === 0
                                ? 'Add a management system above, then add departments, to start building processes.'
                                : 'Add at least one department (Settings → Departments) to start building processes.'
                        }
                    />
                </CardContent>
            </Card>
        );
    }

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader>
                    <CardTitle>Build the tree</CardTitle>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Pick a standard and a department, then add the processes and activities that live at
                        that intersection.
                    </p>
                </CardHeader>
                <CardContent className="space-y-4">
                    <Dimension label="Management system" icon={Boxes}>
                        {managementSystems.map((ms) => (
                            <Chip
                                key={ms.id}
                                active={ms.id === selectedMsId}
                                onClick={() => setMsPick(ms.id)}
                                muted={ms.status === 'archived'}
                            >
                                {ms.name}
                                <span className="ml-1.5 font-mono text-xs opacity-70">{ms.standardCode}</span>
                            </Chip>
                        ))}
                    </Dimension>

                    <Dimension label="Department" icon={Building2}>
                        {departments.map((dept) => (
                            <Chip
                                key={dept.id}
                                active={dept.id === selectedDeptId}
                                onClick={() => setDeptPick(dept.id)}
                            >
                                {dept.name}
                                <span className="ml-1.5 font-mono text-xs opacity-70">{dept.code}</span>
                            </Chip>
                        ))}
                    </Dimension>
                </CardContent>
            </Card>

            <div className="grid gap-4 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader className="flex-row items-center justify-between">
                        <CardTitle className="text-base">
                            {selectedMs?.name} <span className="text-muted-foreground">›</span>{' '}
                            {selectedDept?.name}
                        </CardTitle>
                        <Button size="sm" onClick={openProcessCreate}>
                            <Plus />
                            Add process
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {groupProcesses.length === 0 ? (
                            <EmptyState
                                title="No processes here yet"
                                description="Add the first process for this standard and department."
                                action={<Button onClick={openProcessCreate}>Add process</Button>}
                            />
                        ) : (
                            <SortableList
                                items={groupProcesses}
                                onReorder={reorderProcesses}
                                handleLabel="Reorder process"
                                renderItem={(process) => (
                                    <div className="space-y-2 py-1">
                                        <div className="flex items-center justify-between gap-2">
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium text-foreground">
                                                    {process.name}
                                                </p>
                                                <p className="truncate font-mono text-xs text-muted-foreground">
                                                    {process.code}
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Edit process"
                                                    onClick={() => openProcessEdit(process)}
                                                >
                                                    <Pencil className="size-4" />
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Delete process"
                                                    onClick={() => deleteProcess(process)}
                                                >
                                                    <Trash2 className="size-4" />
                                                </Button>
                                            </div>
                                        </div>

                                        <div className="ml-1 border-l border-border pl-3">
                                            <ActivityList
                                                activities={activitiesOf(process.id)}
                                                onReorder={(ids) => reorderActivities(process.id, ids)}
                                                onEdit={openActivityEdit}
                                                onDelete={deleteActivity}
                                                onToggle={toggleActivity}
                                            />
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                className="mt-1.5"
                                                onClick={() => openActivityCreate(process.id)}
                                            >
                                                <Plus />
                                                Add activity
                                            </Button>
                                        </div>
                                    </div>
                                )}
                            />
                        )}
                    </CardContent>
                </Card>

                <TreePreview
                    managementSystems={managementSystems}
                    departments={departments}
                    processes={processes}
                    activities={activities}
                />
            </div>

            <Sheet open={processOpen} onOpenChange={setProcessOpen}>
                <SheetContent>
                    <SheetHeader>
                        <SheetTitle>{editingProcess ? 'Edit process' : 'New process'}</SheetTitle>
                        <SheetDescription>
                            {selectedMs?.name} › {selectedDept?.name}
                        </SheetDescription>
                    </SheetHeader>
                    <form onSubmit={submitProcess} className="space-y-4 px-4" noValidate>
                        <Field
                            id="process-name"
                            label="Name"
                            value={processForm.data.name}
                            error={processForm.errors.name}
                            onChange={(value) => processForm.setData('name', value)}
                            placeholder="Internal audits"
                        />
                        <Field
                            id="process-code"
                            label="Code"
                            mono
                            value={processForm.data.code}
                            error={processForm.errors.code}
                            onChange={(value) => processForm.setData('code', value)}
                            placeholder="PRC-01"
                        />
                        <SheetFooter>
                            <Button type="submit" disabled={processForm.processing}>
                                {editingProcess ? 'Save changes' : 'Add process'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>

            <Sheet open={activityOpen} onOpenChange={setActivityOpen}>
                <SheetContent>
                    <SheetHeader>
                        <SheetTitle>{editingActivity ? 'Edit activity' : 'New activity'}</SheetTitle>
                        <SheetDescription>Activities are the leaves that collect data later.</SheetDescription>
                    </SheetHeader>
                    <form onSubmit={submitActivity} className="space-y-4 px-4" noValidate>
                        <Field
                            id="activity-name"
                            label="Name"
                            value={activityForm.data.name}
                            error={activityForm.errors.name}
                            onChange={(value) => activityForm.setData('name', value)}
                            placeholder="Audit schedule"
                        />
                        <Field
                            id="activity-code"
                            label="Code"
                            mono
                            value={activityForm.data.code}
                            error={activityForm.errors.code}
                            onChange={(value) => activityForm.setData('code', value)}
                            placeholder="ACT-01"
                        />
                        <SheetFooter>
                            <Button type="submit" disabled={activityForm.processing}>
                                {editingActivity ? 'Save changes' : 'Add activity'}
                            </Button>
                        </SheetFooter>
                    </form>
                </SheetContent>
            </Sheet>
        </div>
    );
}

function ActivityList({
    activities,
    onReorder,
    onEdit,
    onDelete,
    onToggle,
}: {
    activities: ActivityNode[];
    onReorder: (orderedIds: number[]) => void;
    onEdit: (activity: ActivityNode) => void;
    onDelete: (activity: ActivityNode) => void;
    onToggle: (activity: ActivityNode) => void;
}) {
    if (activities.length === 0) {
        return <p className="py-1 text-xs text-muted-foreground">No activities yet.</p>;
    }

    return (
        <SortableList
            items={activities}
            onReorder={onReorder}
            handleLabel="Reorder activity"
            renderItem={(activity) => (
                <div className="flex items-center justify-between gap-2 py-0.5">
                    <div className="flex min-w-0 items-center gap-2">
                        <span className="truncate text-sm text-foreground">{activity.name}</span>
                        <span className="truncate font-mono text-xs text-muted-foreground">{activity.code}</span>
                        {activity.status === 'closed' && <Badge variant="neutral">closed</Badge>}
                    </div>
                    <div className="flex shrink-0 gap-1">
                        <Button variant="ghost" size="icon" aria-label="Manage fields" asChild>
                            <Link href={`/structure/activities/${activity.id}/fields`}>
                                <ListChecks className="size-4" />
                            </Link>
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={activity.status === 'closed' ? 'Reopen activity' : 'Close activity'}
                            onClick={() => onToggle(activity)}
                        >
                            {activity.status === 'closed' ? (
                                <LockOpen className="size-4" />
                            ) : (
                                <Lock className="size-4" />
                            )}
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Edit activity"
                            onClick={() => onEdit(activity)}
                        >
                            <Pencil className="size-4" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Delete activity"
                            onClick={() => onDelete(activity)}
                        >
                            <Trash2 className="size-4" />
                        </Button>
                    </div>
                </div>
            )}
        />
    );
}

function TreePreview({
    managementSystems,
    departments,
    processes,
    activities,
}: StructureBuilderProps) {
    const deptName = (id: number) => departments.find((d) => d.id === id)?.name ?? '—';

    return (
        <Card className="h-fit">
            <CardHeader>
                <CardTitle className="text-base">Live tree</CardTitle>
                <p className="mt-1 text-xs text-muted-foreground">
                    Every standard and its processes — departments are shared across them.
                </p>
            </CardHeader>
            <CardContent className="space-y-4">
                {managementSystems.map((ms) => {
                    const msProcesses = processes.filter((p) => p.managementSystemId === ms.id);
                    const deptIds = [...new Set(msProcesses.map((p) => p.departmentId))];

                    return (
                        <div key={ms.id} className="space-y-1.5">
                            <p className="flex items-center gap-1.5 text-sm font-semibold text-foreground">
                                <Boxes className="size-3.5 text-brand" aria-hidden />
                                {ms.name}
                            </p>
                            {msProcesses.length === 0 ? (
                                <p className="pl-5 text-xs text-muted-foreground">No processes yet.</p>
                            ) : (
                                <ul className="space-y-1 pl-5">
                                    {deptIds.map((deptId) => (
                                        <li key={deptId}>
                                            <p className="text-xs font-medium text-muted-foreground">
                                                {deptName(deptId)}
                                            </p>
                                            <ul className="pl-3">
                                                {msProcesses
                                                    .filter((p) => p.departmentId === deptId)
                                                    .map((p) => (
                                                        <li key={p.id} className="text-xs text-foreground">
                                                            {p.name}
                                                            <span className="text-muted-foreground">
                                                                {' '}
                                                                ·{' '}
                                                                {
                                                                    activities.filter((a) => a.processId === p.id)
                                                                        .length
                                                                }{' '}
                                                                activities
                                                            </span>
                                                        </li>
                                                    ))}
                                            </ul>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    );
                })}
            </CardContent>
        </Card>
    );
}

function Dimension({
    label,
    icon: Icon,
    children,
}: {
    label: string;
    icon: LucideIcon;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <p className="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-muted-foreground">
                <Icon className="size-3.5" aria-hidden />
                {label}
            </p>
            <div className="flex flex-wrap gap-2">{children}</div>
        </div>
    );
}

function Chip({
    active,
    muted = false,
    onClick,
    children,
}: {
    active: boolean;
    muted?: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'inline-flex items-center rounded-md border px-3 py-1.5 text-sm transition-colors',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'border-border bg-card text-foreground hover:bg-accent',
                muted && !active && 'opacity-60',
            )}
        >
            {children}
        </button>
    );
}

function Field({
    id,
    label,
    value,
    error,
    onChange,
    placeholder,
    mono = false,
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
    placeholder?: string;
    mono?: boolean;
}) {
    return (
        <div className="space-y-1.5">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                value={value}
                placeholder={placeholder}
                onChange={(e) => onChange(e.target.value)}
                aria-invalid={Boolean(error)}
                className={mono ? 'font-mono' : undefined}
            />
            {error && <p className="text-xs text-destructive">{error}</p>}
        </div>
    );
}
