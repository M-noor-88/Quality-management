import { router } from '@inertiajs/react';
import { CalendarClock, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import type { ActivitySchedule, ScheduleFrequency, ScheduleFrequencyOption } from '@/types';

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-card px-3 py-1 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background';

interface ScheduleManagerProps {
    activityId: number;
    departmentName: string | null;
    schedule: ActivitySchedule | null;
    frequencies: ScheduleFrequencyOption[];
}

/** Today as `YYYY-MM-DD`, the sensible default first deadline. */
function todayIso(): string {
    return new Date().toISOString().slice(0, 10);
}

/**
 * The Admin's schedule panel for an activity (Activity Scheduling). Sets the recurring cadence that
 * reminds the activity's department before each deadline and warns them once it's overdue — cleared
 * automatically when a record is entered for the period. One schedule per activity, so Save upserts.
 */
export function ScheduleManager({ activityId, departmentName, schedule, frequencies }: ScheduleManagerProps) {
    const [frequency, setFrequency] = useState<ScheduleFrequency>(schedule?.frequency ?? 'monthly');
    const [nextDueOn, setNextDueOn] = useState(schedule?.nextDueOn ?? todayIso());
    const [leadDays, setLeadDays] = useState(schedule?.reminderLeadDays ?? 3);
    const [isActive, setIsActive] = useState(schedule?.isActive ?? true);
    const [busy, setBusy] = useState(false);

    const base = `/structure/activities/${activityId}/schedule`;

    function save() {
        setBusy(true);
        router.post(
            base,
            {
                frequency,
                next_due_on: nextDueOn,
                reminder_lead_days: leadDays,
                is_active: isActive,
            },
            { preserveScroll: true, onFinish: () => setBusy(false) },
        );
    }

    function remove() {
        setBusy(true);
        router.delete(base, { preserveScroll: true, onFinish: () => setBusy(false) });
    }

    return (
        <div className="max-w-xl space-y-5">
            <div className="flex items-start gap-3 rounded-lg border border-border bg-muted/40 p-4 text-sm text-muted-foreground">
                <CalendarClock className="mt-0.5 size-4 shrink-0 text-primary" aria-hidden />
                <p>
                    Set how often this activity must be performed. Everyone in the{' '}
                    <span className="font-medium text-foreground">{departmentName ?? 'activity’s'}</span>{' '}
                    department is reminded before each deadline and warned if it becomes overdue. Entering a
                    data-entry record for the period clears it automatically.
                </p>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor="schedule-frequency">Frequency</Label>
                    <select
                        id="schedule-frequency"
                        className={SELECT_CLASS}
                        value={frequency}
                        onChange={(e) => setFrequency(e.target.value as ScheduleFrequency)}
                    >
                        {frequencies.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="schedule-next-due">Next due date</Label>
                    <Input
                        id="schedule-next-due"
                        type="date"
                        value={nextDueOn}
                        onChange={(e) => setNextDueOn(e.target.value)}
                    />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="schedule-lead">Remind (days before)</Label>
                    <Input
                        id="schedule-lead"
                        type="number"
                        min={0}
                        max={60}
                        value={leadDays}
                        onChange={(e) => setLeadDays(Math.max(0, Number(e.target.value) || 0))}
                    />
                    <p className="text-xs text-muted-foreground">
                        The reminder fires this many days before the deadline.
                    </p>
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="schedule-active">Active</Label>
                    <div className="flex h-9 items-center gap-2">
                        <Switch
                            id="schedule-active"
                            checked={isActive}
                            onCheckedChange={setIsActive}
                            aria-label="Schedule active"
                        />
                        <span className="text-sm text-muted-foreground">
                            {isActive ? 'Reminders on' : 'Paused — no reminders'}
                        </span>
                    </div>
                </div>
            </div>

            <div className="flex items-center gap-2 border-t border-border pt-4">
                <Button onClick={save} disabled={busy}>
                    {schedule ? 'Save schedule' : 'Add schedule'}
                </Button>
                {schedule && (
                    <Button variant="outline" onClick={remove} disabled={busy}>
                        <Trash2 />
                        Remove
                    </Button>
                )}
            </div>
        </div>
    );
}
