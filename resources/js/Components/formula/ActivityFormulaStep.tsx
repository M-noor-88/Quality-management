import { FunctionSquare } from 'lucide-react';
import { useState } from 'react';

import { EmptyState } from '@/Components/app-shell/EmptyState';
import { FormulaManager } from '@/Components/formula/FormulaManager';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { cn } from '@/lib/utils';
import type {
    ActivityNode,
    CalculatedFieldNode,
    DepartmentNode,
    FieldNode,
    ManagementSystemNode,
    ProcessNode,
} from '@/types';

interface ActivityFormulaStepProps {
    managementSystems: ManagementSystemNode[];
    departments: DepartmentNode[];
    processes: ProcessNode[];
    activities: ActivityNode[];
    fields: FieldNode[];
    calculatedFields: CalculatedFieldNode[];
}

/**
 * Wizard Step 5a — pick an activity, then define its calculated fields (KPIs) from its inputs.
 * Mirrors the Step 3 field step's tree picker; the whole field + calc set loads flat and filters
 * client-side.
 */
export function ActivityFormulaStep({
    managementSystems,
    departments,
    processes,
    activities,
    fields,
    calculatedFields,
}: ActivityFormulaStepProps) {
    const msById = new Map(managementSystems.map((m) => [m.id, m]));
    const deptById = new Map(departments.map((d) => [d.id, d]));
    const sortedProcesses = [...processes].sort((a, b) => a.sortOrder - b.sortOrder);
    const activitiesOf = (processId: number) =>
        activities.filter((a) => a.processId === processId).sort((a, b) => a.sortOrder - b.sortOrder);

    const [pick, setPick] = useState<number | null>(null);
    const selectedId = pick !== null && activities.some((a) => a.id === pick) ? pick : (activities[0]?.id ?? null);
    const selected = activities.find((a) => a.id === selectedId) ?? null;
    const calcCount = (activityId: number) => calculatedFields.filter((c) => c.activityId === activityId).length;

    if (activities.length === 0) {
        return (
            <Card>
                <CardContent className="pt-6">
                    <EmptyState
                        icon={FunctionSquare}
                        title="No activities yet"
                        description="Add activities and their fields in the earlier steps, then define KPIs here."
                    />
                </CardContent>
            </Card>
        );
    }

    return (
        <div className="grid gap-4 lg:grid-cols-[260px_minmax(0,1fr)]">
            <Card className="h-fit">
                <CardHeader>
                    <CardTitle className="text-base">Activities</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {sortedProcesses.map((process) => {
                        const acts = activitiesOf(process.id);
                        if (acts.length === 0) {
                            return null;
                        }
                        const ms = msById.get(process.managementSystemId);
                        const dept = deptById.get(process.departmentId);

                        return (
                            <div key={process.id} className="space-y-1">
                                <p className="truncate text-xs font-medium uppercase tracking-wide text-muted-foreground">
                                    {ms?.name} › {dept?.name} · {process.name}
                                </p>
                                <div className="space-y-0.5">
                                    {acts.map((activity) => (
                                        <button
                                            key={activity.id}
                                            type="button"
                                            onClick={() => setPick(activity.id)}
                                            aria-pressed={activity.id === selectedId}
                                            className={cn(
                                                'flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left text-sm transition-colors',
                                                activity.id === selectedId
                                                    ? 'bg-accent font-medium text-accent-foreground'
                                                    : 'hover:bg-accent',
                                            )}
                                        >
                                            <span className="truncate">{activity.name}</span>
                                            <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                                                {calcCount(activity.id)}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        );
                    })}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{selected?.name} — calculated fields</CardTitle>
                </CardHeader>
                <CardContent>
                    {selected && (
                        <FormulaManager
                            activityId={selected.id}
                            fields={fields.filter((f) => f.activityId === selected.id)}
                            calculatedFields={calculatedFields.filter((c) => c.activityId === selected.id)}
                        />
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
