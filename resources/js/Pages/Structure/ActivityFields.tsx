import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';

import { PageHeader } from '@/Components/app-shell/PageHeader';
import { FormulaManager } from '@/Components/formula/FormulaManager';
import { FieldManager } from '@/Components/forms/FieldManager';
import { ScheduleManager } from '@/Components/structure/ScheduleManager';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/Components/ui/tabs';
import { AppLayout } from '@/Layouts/AppLayout';
import type {
    ActivitySchedule,
    CalculatedFieldNode,
    FieldNode,
    ScheduleFrequencyOption,
} from '@/types';

interface ActivityFieldsProps {
    activity: {
        id: number;
        name: string;
        code: string;
        processName: string | null;
        managementSystemName: string | null;
        departmentName: string | null;
    };
    fields: FieldNode[];
    calculatedFields: CalculatedFieldNode[];
    schedule: ActivitySchedule | null;
    scheduleFrequencies: ScheduleFrequencyOption[];
}

const TABS = ['fields', 'calculated', 'schedule'] as const;
type TabValue = (typeof TABS)[number];

/**
 * Which tab `?tab=` asks for. Deep-linking each tab is what lets other screens — the data-entry
 * activity page in particular — offer Fields / Calculation / Schedule as three separate links
 * that each land where they say they do, instead of one link plus a hunt.
 */
function tabFromUrl(url: string): TabValue {
    const requested = new URL(url, 'http://localhost').searchParams.get('tab');

    return TABS.includes(requested as TabValue) ? (requested as TabValue) : 'fields';
}

/**
 * Standalone configuration for a single activity (admin-only) — the post-setup home for its
 * inputs (Fields), its KPIs (Calculated Fields) and its recurring cadence (Schedule), reached
 * from the structure tree or from the activity's own data-entry screen.
 */
export default function ActivityFields({
    activity,
    fields,
    calculatedFields,
    schedule,
    scheduleFrequencies,
}: ActivityFieldsProps) {
    const { url } = usePage();
    const context = [activity.managementSystemName, activity.departmentName, activity.processName]
        .filter(Boolean)
        .join(' › ');

    const [tab, setTab] = useState<TabValue>(() => tabFromUrl(url));
    // Follow the URL when it changes under us (back/forward, or another `?tab=` link on this page)
    // without an effect — the render-phase reset React documents for derived state.
    const [syncedUrl, setSyncedUrl] = useState(url);
    if (syncedUrl !== url) {
        setSyncedUrl(url);
        setTab(tabFromUrl(url));
    }

    return (
        <AppLayout breadcrumbs={[{ label: 'Structure', href: '/settings/structure' }, { label: activity.name }]}>
            <Head title={`${activity.name} — Fields`} />

            <PageHeader
                title={activity.name}
                description={context || 'Define the fields users fill in and the KPIs derived from them.'}
                actions={
                    <Button variant="outline" asChild>
                        <Link href="/settings/structure">
                            <ArrowLeft />
                            Structure
                        </Link>
                    </Button>
                }
            />

            <Tabs value={tab} onValueChange={(value) => setTab(value as TabValue)}>
                <TabsList>
                    <TabsTrigger value="fields">Fields</TabsTrigger>
                    <TabsTrigger value="calculated">Calculated Fields</TabsTrigger>
                    <TabsTrigger value="schedule">Schedule</TabsTrigger>
                </TabsList>

                <TabsContent value="fields">
                    <Card>
                        <CardContent className="pt-6">
                            <FieldManager activityId={activity.id} fields={fields} />
                        </CardContent>
                    </Card>
                </TabsContent>

                <TabsContent value="calculated">
                    <Card>
                        <CardContent className="pt-6">
                            <FormulaManager
                                activityId={activity.id}
                                fields={fields}
                                calculatedFields={calculatedFields}
                            />
                        </CardContent>
                    </Card>
                </TabsContent>

                <TabsContent value="schedule">
                    <Card>
                        <CardContent className="pt-6">
                            <ScheduleManager
                                activityId={activity.id}
                                departmentName={activity.departmentName}
                                schedule={schedule}
                                frequencies={scheduleFrequencies}
                            />
                        </CardContent>
                    </Card>
                </TabsContent>
            </Tabs>
        </AppLayout>
    );
}
