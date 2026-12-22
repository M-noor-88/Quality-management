import { useForm } from '@inertiajs/react';
import { KeyRound, ShieldAlert, ShieldCheck } from 'lucide-react';
import { type FormEvent } from 'react';

import { formatDate } from '@/lib/dates';
import type { SettingsSecurity } from '@/types';

/**
 * Change your own Console password — the reason this page exists.
 *
 * `CreateConsultantAction` issues a consultant a one-time `Str::password(16)` for the super admin
 * to relay by hand, and until now nothing could replace it: no self-service form, and no
 * `/forgot-password` on the central domain. So the panel leads with whether that is still the
 * situation for *this* account, because a form alone does not tell anyone they need to use it.
 *
 * `passwordChangedAt === null` is stated as **"never changed"**, not as "not recorded" — the
 * distinction §5 rule 31 usually insists on. It is safe here for a specific, checkable reason: no
 * code path existed that could change a platform password, so there is nothing an audit row could
 * have missed. See `PlatformSettingsData`'s class docblock.
 */
export function SettingsPassword({ security }: { security: SettingsSecurity }) {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });
    const neverChanged = security.passwordChangedAt === null;

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put('/settings/password', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            // A wrong current password must not leave the new one sitting in the DOM.
            onError: () => form.reset('current_password', 'password', 'password_confirmation'),
        });
    }

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <KeyRound />
                        </span>
                        Password
                    </div>
                    <div className="subtitle">
                        {neverChanged
                            ? 'Still the password this account was created with'
                            : `Last changed ${formatDate(security.passwordChangedAt)}`}
                    </div>
                </div>
            </div>

            <div className="card-body">
                {neverChanged ? (
                    <div className="note warn">
                        <ShieldAlert aria-hidden />
                        <div>
                            <b>This account has never had its password changed.</b> It is still on
                            the one it was set up with — relayed by hand for a consultant, or set in
                            deployment for the first super admin. Either way at least one other
                            person has seen it, and anything they do with it is recorded in the
                            audit trail under your name.
                            {security.accountAgeDays !== null && security.accountAgeDays > 0 && (
                                <>
                                    {' '}
                                    That has been the case for {security.accountAgeDays}{' '}
                                    {security.accountAgeDays === 1 ? 'day' : 'days'}.
                                </>
                            )}
                        </div>
                    </div>
                ) : (
                    <div className="note ok">
                        <ShieldCheck aria-hidden />
                        <div>
                            Changed on {formatDate(security.passwordChangedAt)}
                            {security.passwordAgeDays !== null && security.passwordAgeDays > 0 && (
                                <>
                                    {' '}
                                    — {security.passwordAgeDays}{' '}
                                    {security.passwordAgeDays === 1 ? 'day' : 'days'} ago
                                </>
                            )}
                            . The one-time password this account was created with no longer works.
                        </div>
                    </div>
                )}

                <form onSubmit={submit} noValidate style={{ marginTop: 14 }}>
                    <div className="form-field">
                        <label htmlFor="pw-current">
                            Current password <span className="req">*</span>
                        </label>
                        <input
                            id="pw-current"
                            type="password"
                            className={`form-input${form.errors.current_password ? ' error' : ''}`}
                            value={form.data.current_password}
                            onChange={(e) => form.setData('current_password', e.target.value)}
                            autoComplete="current-password"
                            aria-invalid={Boolean(form.errors.current_password)}
                            aria-describedby={
                                form.errors.current_password ? 'pw-current-error' : undefined
                            }
                        />
                        {form.errors.current_password && (
                            <div className="field-error" id="pw-current-error">
                                {form.errors.current_password}
                            </div>
                        )}
                    </div>

                    <div className="form-field">
                        <label htmlFor="pw-new">
                            New password <span className="req">*</span>
                        </label>
                        <input
                            id="pw-new"
                            type="password"
                            className={`form-input${form.errors.password ? ' error' : ''}`}
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            autoComplete="new-password"
                            aria-invalid={Boolean(form.errors.password)}
                            aria-describedby={form.errors.password ? 'pw-new-error' : 'pw-new-hint'}
                        />
                        {form.errors.password ? (
                            <div className="field-error" id="pw-new-error">
                                {form.errors.password}
                            </div>
                        ) : (
                            <div className="field-hint" id="pw-new-hint">
                                Must differ from your current one. The rules are the same as the
                                ones your clients&rsquo; users sign up under.
                            </div>
                        )}
                    </div>

                    <div className="form-field">
                        <label htmlFor="pw-confirm">
                            Confirm new password <span className="req">*</span>
                        </label>
                        <input
                            id="pw-confirm"
                            type="password"
                            className="form-input"
                            value={form.data.password_confirmation}
                            onChange={(e) => form.setData('password_confirmation', e.target.value)}
                            autoComplete="new-password"
                        />
                    </div>

                    {/* Rule 15: an explanation only where the reader would otherwise assume
                        something false. People expect a password change to end other sessions,
                        and here it cannot — Console sessions live in Redis and nothing ties them
                        to the password hash. Saying nothing would let the assumption stand. */}
                    {!security.canRevokeOtherSessions && (
                        <div className="field-hint" style={{ marginBottom: 12 }}>
                            Changing your password does <b>not</b> sign you out anywhere else. A
                            session already open on another machine keeps working until it expires
                            after {security.sessionLifetimeMinutes} minutes of inactivity. If you
                            think someone else has your account, change the password and ask a super
                            admin to deactivate it — that takes effect immediately.
                        </div>
                    )}

                    <div className="wizard-foot">
                        <span />
                        <button
                            type="submit"
                            className="btn-add"
                            disabled={
                                form.processing ||
                                form.data.current_password === '' ||
                                form.data.password === ''
                            }
                        >
                            <KeyRound aria-hidden />
                            {form.processing ? 'Changing…' : 'Change password'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
