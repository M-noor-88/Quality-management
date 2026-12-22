import { render, screen, within } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

import { SettingsStaff } from '@/Components/platform/SettingsStaff';
import type { SettingsStaff as SettingsStaffPayload, SettingsStaffRow } from '@/types';

vi.mock('@inertiajs/react', () => ({
    Link: ({ children, href }: { children: ReactNode; href: string }) => (
        <a href={href}>{children}</a>
    ),
}));

function row(partial: Partial<SettingsStaffRow> = {}): SettingsStaffRow {
    return {
        id: 1,
        name: 'Sara Haddad',
        email: 'sara@qms.test',
        role: 'consultant',
        roleLabel: 'Consultant',
        isActive: true,
        isYou: false,
        assignedCount: 3,
        createdAt: '2026-06-01T09:00:00+00:00',
        passwordChangedAt: '2026-08-01T09:00:00+00:00',
        lastActionAt: '2026-08-25T09:00:00+00:00',
        ...partial,
    };
}

function staff(partial: Partial<SettingsStaffPayload> = {}): SettingsStaffPayload {
    return {
        rows: [row()],
        total: 1,
        superAdmins: 0,
        consultants: 1,
        inactive: 0,
        neverChanged: 0,
        ...partial,
    };
}

describe('SettingsStaff', () => {
    it('lists a super admin, who appears nowhere else in the Console', () => {
        render(
            <SettingsStaff
                staff={staff({
                    rows: [
                        row({
                            id: 9,
                            name: 'Owner',
                            role: 'super_admin',
                            roleLabel: 'Super Admin',
                        }),
                    ],
                    superAdmins: 1,
                    consultants: 0,
                })}
            />,
        );

        expect(screen.getByText('Owner')).toBeInTheDocument();
        expect(screen.getByText('Super Admin')).toBeInTheDocument();
    });

    it('does not render a super admin as having zero clients', () => {
        // Rule 5: zero and not-applicable are different facts. `withCount('assignedTenants')`
        // truthfully returns 0 for a super admin, who nonetheless reaches every client — printing
        // the 0 would read as a coverage gap.
        render(
            <SettingsStaff
                staff={staff({
                    rows: [
                        row({ role: 'super_admin', roleLabel: 'Super Admin', assignedCount: 0 }),
                    ],
                    superAdmins: 1,
                    consultants: 0,
                })}
            />,
        );

        expect(screen.getByText('All clients')).toBeInTheDocument();
        expect(screen.queryByText('None assigned')).not.toBeInTheDocument();
    });

    it('flags an account still on the password it was created with', () => {
        render(
            <SettingsStaff
                staff={staff({ rows: [row({ passwordChangedAt: null })], neverChanged: 1 })}
            />,
        );

        expect(screen.getByText('Never changed')).toBeInTheDocument();
        expect(
            screen.getByText(/still on the password they were created with/),
        ).toBeInTheDocument();
    });

    it('raises no alarm when every account has changed its password', () => {
        // Rule 14: a console that looks identical on a good day and a bad one stops being read.
        render(<SettingsStaff staff={staff({ neverChanged: 0 })} />);

        expect(screen.queryByText(/still on the password/)).not.toBeInTheDocument();
    });

    it('separates a deactivated account from an active one in words, not only colour', () => {
        render(<SettingsStaff staff={staff({ rows: [row({ isActive: false })], inactive: 1 })} />);

        expect(screen.getByText('Deactivated')).toBeInTheDocument();
        expect(screen.getByText(/deactivated, who cannot/)).toBeInTheDocument();
    });

    it('marks which row is you', () => {
        render(<SettingsStaff staff={staff({ rows: [row({ isYou: true })] })} />);

        expect(screen.getByText('You')).toBeInTheDocument();
    });

    it('says an account has never signed in rather than leaving the cell blank', () => {
        render(<SettingsStaff staff={staff({ rows: [row({ lastActionAt: null })] })} />);

        expect(screen.getByText('Never signed in')).toBeInTheDocument();
    });

    it('isolates staff names for bidirectional text', () => {
        // Rule 16: production names are Arabic inside an English LTR layout, and an un-isolated
        // RTL run reorders the words around it.
        const { container } = render(<SettingsStaff staff={staff()} />);
        const name = within(container).getByText('Sara Haddad');

        expect(name).toHaveAttribute('dir', 'auto');
    });
});
