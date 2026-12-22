import { Check } from 'lucide-react';

import { Badge } from '@/Components/ui/badge';
import { WIZARD_STEPS } from '@/lib/wizard';
import { cn } from '@/lib/utils';

interface WizardStepperProps {
    /** The active step's `order` (1-based). */
    current: number;
    /** Navigate to an available step. */
    onNavigate: (order: number) => void;
}

/**
 * The Setup Wizard rail (Design §9). Lists every step; available steps are clickable, future
 * ones are disabled placeholders. Steps before the current one read as done. The real gate is
 * server-side — this is just navigation.
 */
export function WizardStepper({ current, onNavigate }: WizardStepperProps) {
    return (
        <nav aria-label="Setup steps" className="space-y-1">
            {WIZARD_STEPS.map((step) => {
                const isActive = step.order === current;
                const isDone = step.available && step.order < current;
                const Icon = step.icon;

                return (
                    <button
                        key={step.key}
                        type="button"
                        disabled={!step.available}
                        aria-current={isActive ? 'step' : undefined}
                        onClick={() => onNavigate(step.order)}
                        className={cn(
                            'flex w-full items-center gap-3 rounded-md px-2.5 py-2 text-left text-sm transition-colors',
                            isActive
                                ? 'bg-accent font-semibold text-accent-foreground'
                                : 'text-foreground hover:bg-accent',
                            !step.available && 'cursor-not-allowed opacity-60 hover:bg-transparent',
                        )}
                    >
                        <span
                            className={cn(
                                'flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                                isActive
                                    ? 'bg-primary text-primary-foreground'
                                    : isDone
                                      ? 'bg-brand text-brand-foreground'
                                      : 'bg-muted text-muted-foreground',
                            )}
                        >
                            {isDone ? <Check className="size-3.5" aria-hidden /> : step.order}
                        </span>

                        <span className="flex min-w-0 flex-1 items-center gap-2">
                            <Icon className="size-4 shrink-0" aria-hidden />
                            <span className="truncate">{step.label}</span>
                        </span>

                        {!step.available && <Badge variant="neutral">Soon</Badge>}
                    </button>
                );
            })}
        </nav>
    );
}
