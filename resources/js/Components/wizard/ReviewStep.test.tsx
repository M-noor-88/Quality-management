import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { router } from '@inertiajs/react';

import { ReviewStep } from './ReviewStep';
import type { WizardSummary } from '@/types';

vi.mock('@inertiajs/react', () => ({ router: { post: vi.fn() } }));

const summary: WizardSummary = {
    managementSystems: 1,
    departments: 2,
    processes: 3,
    activities: 4,
    fields: 5,
    calculatedFields: 6,
    widgets: 7,
    users: 8,
};

describe('ReviewStep', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('renders the review summary counts', () => {
        render(<ReviewStep summary={summary} warnings={[]} setupCompleted={false} activatedAt={null} />);

        expect(screen.getByText('Management systems')).toBeInTheDocument();
        expect(screen.getByText('8')).toBeInTheDocument();
    });

    it('shows a clean bill when there are no warnings', () => {
        render(<ReviewStep summary={summary} warnings={[]} setupCompleted={false} activatedAt={null} />);

        expect(screen.getByText(/All checks passed/)).toBeInTheDocument();
    });

    it('lists warnings but still allows activation (warnings never block)', () => {
        render(
            <ReviewStep
                summary={summary}
                warnings={[{ code: 'activity_without_fields', message: 'Activity "X" has no fields.', scope: 'X' }]}
                setupCompleted={false}
                activatedAt={null}
            />,
        );

        expect(screen.getByText(/has no fields/)).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Activate system/i })).toBeEnabled();
    });

    it('posts to the activate endpoint on click', () => {
        render(<ReviewStep summary={summary} warnings={[]} setupCompleted={false} activatedAt={null} />);

        fireEvent.click(screen.getByRole('button', { name: /Activate system/i }));

        expect(router.post).toHaveBeenCalledWith('/setup/activate', {}, expect.anything());
    });

    it('shows the activated state and hides the button once live', () => {
        render(
            <ReviewStep summary={summary} warnings={[]} setupCompleted activatedAt="2026-06-06T00:00:00Z" />,
        );

        expect(screen.getByText(/System activated/)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Activate system/i })).not.toBeInTheDocument();
    });
});
