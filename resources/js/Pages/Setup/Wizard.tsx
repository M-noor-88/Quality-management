import { Head, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import { useState } from 'react';

import { AnalyticsStep } from '@/Components/analytics/AnalyticsStep';
import { WizardDepartments } from '@/Components/access/WizardDepartments';
import { WizardUsersStep } from '@/Components/access/WizardUsersStep';
import { PageHeader } from '@/Components/app-shell/PageHeader';
import { ActivityFormulaStep } from '@/Components/formula/ActivityFormulaStep';
import { ActivityFieldStep } from '@/Components/forms/ActivityFieldStep';
import { ManagementSystemsPanel } from '@/Components/structure/ManagementSystemsPanel';
import { StructureBuilder } from '@/Components/structure/StructureBuilder';
import { ReviewStep } from '@/Components/wizard/ReviewStep';
import { SavedIndicator } from '@/Components/wizard/SavedIndicator';
import { WizardStepper } from '@/Components/wizard/WizardStepper';
import { Button } from '@/Components/ui/button';
import { AppLayout } from '@/Layouts/AppLayout';
import { WIZARD_STEPS } from '@/lib/wizard';
import type {
    CalculatedFieldNode,
    ChartSource,
    FieldNode,
    StructureTree,
    WidgetNode,
    WizardOption,
    WizardSummary,
    WizardUserRow,
    WizardWarning,
} from '@/types';

interface WizardProps extends StructureTree {
    fields: FieldNode[];
    calculatedFields: CalculatedFieldNode[];
    widgets: WidgetNode[];
    sources: ChartSource[];
    roles: WizardOption[];
    users: WizardUserRow[];
    currentStep: number;
    summary: WizardSummary;
    warnings: WizardWarning[];
    setupCompleted: boolean;
    activatedAt: string | null;
}

const AVAILABLE = WIZARD_STEPS.filter((step) => step.available).map((step) => step.order);

/**
 * The Setup Wizard (admin-only) — the guided org-admin onboarding flow across all six steps. Each
 * step reuses the same panels as its standalone module page and saves incrementally (D5 — the
 * "Saved" indicator reflects this); Step 6 reviews the build and ships "Activate System".
 */
export default function Wizard({
    currentStep,
    fields,
    calculatedFields,
    widgets,
    sources,
    roles,
    users,
    summary,
    warnings,
    setupCompleted,
    activatedAt,
    ...tree
}: WizardProps) {
    // Resume on the saved step, but never land on a not-yet-built step.
    const [step, setStep] = useState(() => (AVAILABLE.includes(currentStep) ? currentStep : AVAILABLE[0]));

    function goTo(order: number) {
        setStep(order);
        router.post('/setup/step', { step: order }, { preserveScroll: true, preserveState: true });
    }

    const prev = [...AVAILABLE].reverse().find((order) => order < step);
    const next = AVAILABLE.find((order) => order > step);

    return (
        <AppLayout breadcrumbs={[{ label: 'Setup' }]}>
            <Head title="Set up your system" />

            <PageHeader
                title="Set up your system"
                description="Build your compliance structure step by step. Progress saves as you go."
                actions={<SavedIndicator />}
            />

            <div className="grid gap-6 lg:grid-cols-[230px_minmax(0,1fr)]">
                <aside className="lg:sticky lg:top-0 lg:h-fit">
                    <WizardStepper current={step} onNavigate={goTo} />
                </aside>

                <div className="space-y-4">
                    {step === 1 && (
                        <>
                            <ManagementSystemsPanel
                                managementSystems={tree.managementSystems}
                                standards={tree.standards}
                            />
                            <WizardDepartments departments={tree.departments} />
                        </>
                    )}
                    {step === 2 && (
                        <StructureBuilder
                            managementSystems={tree.managementSystems}
                            departments={tree.departments}
                            processes={tree.processes}
                            activities={tree.activities}
                        />
                    )}
                    {step === 3 && (
                        <ActivityFieldStep
                            managementSystems={tree.managementSystems}
                            departments={tree.departments}
                            processes={tree.processes}
                            activities={tree.activities}
                            fields={fields}
                        />
                    )}
                    {step === 4 && (
                        <ActivityFormulaStep
                            managementSystems={tree.managementSystems}
                            departments={tree.departments}
                            processes={tree.processes}
                            activities={tree.activities}
                            fields={fields}
                            calculatedFields={calculatedFields}
                        />
                    )}
                    {step === 5 && <WizardUsersStep users={users} roles={roles} departments={tree.departments} />}
                    {step === 6 && <AnalyticsStep widgets={widgets} sources={sources} />}
                    {step === 7 && (
                        <ReviewStep
                            summary={summary}
                            warnings={warnings}
                            setupCompleted={setupCompleted}
                            activatedAt={activatedAt}
                        />
                    )}

                    <div className="flex items-center justify-between">
                        {prev !== undefined ? (
                            <Button variant="outline" onClick={() => goTo(prev)}>
                                <ArrowLeft />
                                Back
                            </Button>
                        ) : (
                            <span />
                        )}
                        {next !== undefined ? (
                            <Button onClick={() => goTo(next)}>
                                Next
                                <ArrowRight />
                            </Button>
                        ) : (
                            <span />
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
