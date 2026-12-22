import { render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import Records from '@/Pages/Platform/Consultation/Records';
import type { ConsultationActivityOption, ConsultationOrg, RecordFilterOptions } from '@/types';

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => <a href={href}>{children}</a>,
    router: { get: vi.fn() },
}));
vi.mock('@/Layouts/PlatformLayout', () => ({
    PlatformLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const ORG: ConsultationOrg = { name: 'Acme', slug: 'acme', status: 'active' };
const ACTIVITIES: ConsultationActivityOption[] = [
    { id: 1, name: 'Audit log', context: 'ISO 9001 › Quality › Audits' },
];
const NO_OPTIONS: RecordFilterOptions = { users: [], statuses: [] };

describe('Consultation Records', () => {
    it('shows an empty state when the org has no activities', () => {
        render(
            <Records
                organization={ORG}
                activities={[]}
                selectedActivityId={null}
                fields={[]}
                records={[]}
                filters={{}}
                filterOptions={NO_OPTIONS}
            />,
        );

        expect(screen.getByText('No activities defined')).toBeInTheDocument();
    });

    it('renders the activity picker and a clean empty history', () => {
        render(
            <Records
                organization={ORG}
                activities={ACTIVITIES}
                selectedActivityId={1}
                fields={[]}
                records={[]}
                filters={{}}
                filterOptions={{
                    users: [],
                    statuses: [
                        { value: 'draft', label: 'Draft' },
                        { value: 'submitted', label: 'Submitted' },
                    ],
                }}
            />,
        );

        expect(screen.getByText(/Audit log/)).toBeInTheDocument();
        expect(screen.getByText('Nothing entered yet')).toBeInTheDocument();
    });
});
