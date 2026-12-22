import { router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Rocket } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import type { WizardSummary, WizardWarning } from '@/types';

interface ReviewStepProps {
    summary: WizardSummary;
    warnings: WizardWarning[];
    setupCompleted: boolean;
    activatedAt: string | null;
}

const SUMMARY_TILES: { key: keyof WizardSummary; label: string }[] = [
    { key: 'managementSystems', label: 'Management systems' },
    { key: 'departments', label: 'Departments' },
    { key: 'processes', label: 'Processes' },
    { key: 'activities', label: 'Activities' },
    { key: 'fields', label: 'Fields' },
    { key: 'calculatedFields', label: 'Calculated fields' },
    { key: 'widgets', label: 'Widgets' },
    { key: 'users', label: 'Users' },
];

/**
 * Step 6 — Review & Activate (D5). Rolls up what was built (counts), lists the validation
 * warnings (advisory only — they never block), and ships "Activate System": there is no atomic
 * "Generate" job — the system is already built, this just flips it live and invites the team.
 */
export function ReviewStep({ summary, warnings, setupCompleted, activatedAt }: ReviewStepProps) {
    const [processing, setProcessing] = useState(false);
    const activated = activatedAt !== null || setupCompleted;

    function activate() {
        router.post(
            '/setup/activate',
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader>
                    <CardTitle>Review</CardTitle>
                    <p className="mt-1 text-sm text-muted-foreground">Everything you have built so far.</p>
                </CardHeader>
                <CardContent>
                    <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {SUMMARY_TILES.map((tile) => (
                            <div key={tile.key} className="rounded-lg border border-border bg-card p-3">
                                <dt className="text-xs text-muted-foreground">{tile.label}</dt>
                                <dd className="mt-1 text-2xl font-semibold tabular-nums text-foreground">
                                    {summary[tile.key]}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Validation results</CardTitle>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Warnings are advisory — they never block activation.
                    </p>
                </CardHeader>
                <CardContent>
                    {warnings.length === 0 ? (
                        <div className="flex items-center gap-2 text-sm text-success">
                            <CheckCircle2 className="size-4" aria-hidden />
                            All checks passed. Nothing flagged.
                        </div>
                    ) : (
                        <ul className="space-y-2" aria-label="Validation warnings">
                            {warnings.map((warning, index) => (
                                <li
                                    key={`${warning.code}-${index}`}
                                    className="flex items-start gap-2 rounded-md bg-warning/10 p-2.5 text-sm"
                                >
                                    <AlertTriangle
                                        className="mt-0.5 size-4 shrink-0 text-warning-foreground"
                                        aria-hidden
                                    />
                                    <span className="text-foreground">{warning.message}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>

            <Card>
                <CardContent className="flex flex-col items-start gap-3 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    {activated ? (
                        <div className="flex items-center gap-2 text-sm">
                            <CheckCircle2 className="size-5 text-success" aria-hidden />
                            <span className="font-medium text-foreground">System activated.</span>
                            <span className="text-muted-foreground">Your team has been invited.</span>
                        </div>
                    ) : (
                        <div>
                            <p className="font-medium text-foreground">Ready to go live?</p>
                            <p className="text-sm text-muted-foreground">
                                Activating invites your team and opens the system for daily work.
                            </p>
                        </div>
                    )}

                    {!activated && (
                        <Button onClick={activate} disabled={processing}>
                            <Rocket />
                            Activate system
                        </Button>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
