import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { SettingsPassword } from '@/Components/platform/SettingsPassword';
import type { SettingsSecurity } from '@/types';

vi.mock('@inertiajs/react', () => ({
    useForm: () => ({
        data: { current_password: '', password: '', password_confirmation: '' },
        errors: {},
        processing: false,
        setData: vi.fn(),
        reset: vi.fn(),
        put: vi.fn(),
    }),
}));

function security(partial: Partial<SettingsSecurity> = {}): SettingsSecurity {
    return {
        passwordChangedAt: '2026-08-20T09:00:00+00:00',
        passwordAgeDays: 6,
        accountAgeDays: 86,
        sessionLifetimeMinutes: 120,
        canRevokeOtherSessions: false,
        canResetByEmail: false,
        ...partial,
    };
}

describe('SettingsPassword', () => {
    it('warns when the account is still on the password it was created with', () => {
        // The whole reason the page exists: consultants are issued a one-time password that a
        // super admin generates and reads out, and nothing could replace it until now.
        render(
            <SettingsPassword
                security={security({ passwordChangedAt: null, passwordAgeDays: null })}
            />,
        );

        expect(screen.getByText(/never had its password changed/)).toBeInTheDocument();
    });

    it('states how long that has been the case', () => {
        render(
            <SettingsPassword
                security={security({
                    passwordChangedAt: null,
                    passwordAgeDays: null,
                    accountAgeDays: 86,
                })}
            />,
        );

        expect(screen.getByText(/86 days/)).toBeInTheDocument();
    });

    it('does not warn once the password has been changed', () => {
        // Rule 14: an all-clear must look different from an alarm, or neither gets read.
        render(<SettingsPassword security={security()} />);

        expect(screen.queryByText(/never had its password changed/)).not.toBeInTheDocument();
        expect(screen.getByText(/no longer works/)).toBeInTheDocument();
    });

    it('says plainly that a password change does not sign you out elsewhere', () => {
        // Rule 15: an explanation exactly where the reader would otherwise assume something false.
        // Console sessions are in Redis with nothing tying them to the password hash, so the
        // universal expectation is wrong here and silence would let it stand.
        render(<SettingsPassword security={security({ canRevokeOtherSessions: false })} />);

        expect(screen.getByText(/sign you out anywhere else/)).toBeInTheDocument();
        // And what to do instead, because "we cannot" without a next step is not a warning.
        expect(screen.getByText(/deactivate it/)).toBeInTheDocument();
        expect(screen.getByText(/120 minutes/)).toBeInTheDocument();
    });

    it('asks for the current password as well as the new one', () => {
        render(<SettingsPassword security={security()} />);

        expect(screen.getByLabelText(/Current password/)).toBeInTheDocument();
        expect(screen.getByLabelText(/^New password/)).toBeInTheDocument();
        expect(screen.getByLabelText(/Confirm new password/)).toBeInTheDocument();
    });
});
