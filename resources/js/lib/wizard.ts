import { Boxes, FunctionSquare, Layers, LayoutDashboard, ListChecks, Users, Workflow, type LucideIcon } from 'lucide-react';

/**
 * The Setup Wizard steps. `setup_current_step` persists the active step's `order` so an admin
 * resumes where they left off. Sprint 4 ships the first two functional steps; the rest light
 * up in their sprints, and Sprint 13 adds the full orchestration + activation.
 */
export interface WizardStepDef {
    order: number;
    key: string;
    label: string;
    icon: LucideIcon;
    /** Built and interactive inside the wizard now (vs. a placeholder for a later sprint). */
    available: boolean;
}

export const WIZARD_STEPS: WizardStepDef[] = [
    { order: 1, key: 'management-systems', label: 'Standards & Departments', icon: Boxes, available: true },
    { order: 2, key: 'structure', label: 'Processes & Activities', icon: Workflow, available: true },
    { order: 3, key: 'fields', label: 'Fields', icon: Layers, available: true },
    { order: 4, key: 'formulas', label: 'Calculated Fields', icon: FunctionSquare, available: true },
    { order: 5, key: 'users', label: 'Users & Access', icon: Users, available: true },
    { order: 6, key: 'analytics', label: 'Widgets', icon: LayoutDashboard, available: true },
    { order: 7, key: 'review', label: 'Review & Activate', icon: ListChecks, available: true },
];
