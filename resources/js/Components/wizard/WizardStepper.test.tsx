import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { WizardStepper } from './WizardStepper';

describe('WizardStepper', () => {
    it('renders every step, all now built and navigable', () => {
        render(<WizardStepper current={1} onNavigate={() => {}} />);

        expect(screen.getByRole('button', { name: /Standards & Departments/ })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Processes & Activities/ })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Users & Access/ })).toBeInTheDocument();
        // The final review step is delivered in Sprint 13 — enabled, not a placeholder.
        expect(screen.getByRole('button', { name: /Review & Activate/ })).toBeEnabled();
    });

    it('navigates to a step when clicked', () => {
        const onNavigate = vi.fn();
        render(<WizardStepper current={1} onNavigate={onNavigate} />);

        fireEvent.click(screen.getByRole('button', { name: /Processes & Activities/ }));

        expect(onNavigate).toHaveBeenCalledWith(2);
    });

    it('navigates to the review step', () => {
        const onNavigate = vi.fn();
        render(<WizardStepper current={1} onNavigate={onNavigate} />);

        fireEvent.click(screen.getByRole('button', { name: /Review & Activate/ }));

        expect(onNavigate).toHaveBeenCalledWith(7);
    });
});
