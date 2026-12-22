import { useForm } from '@inertiajs/react';
import { Save, ShieldAlert, UserCog } from 'lucide-react';
import { type FormEvent } from 'react';

import { initials } from '@/lib/initials';
import type { SettingsAccount } from '@/types';

/**
 * Your own name and email.
 *
 * The email field is gated on your current password and the name field is not, which is a
 * deliberate asymmetry rather than an oversight: the email **is** the sign-in credential, so
 * changing it on an unlocked machine is how an account is taken over, while the name is not a
 * credential at all. Demanding a password to correct a typo in a name trains people to type it
 * reflexively, which is the habit the gate exists to protect.
 *
 * The password field only appears once the email actually differs, so the common case — fixing a
 * name — is one field and one button.
 */
export function SettingsIdentity({ account }: { account: SettingsAccount }) {
    const form = useForm({ name: account.name, email: account.email, current_password: '' });

    const nameChanged = form.data.name.trim() !== account.name;
    // `platform_users.email` is citext, so a change of casing is not a change of address — the
    // server compares the same way, and the two must agree or the gate appears without cause.
    const emailChanged = form.data.email.trim().toLowerCase() !== account.email.toLowerCase();
    const dirty = nameChanged || emailChanged;

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put('/settings/profile', {
            preserveScroll: true,
            onSuccess: () => form.setData('current_password', ''),
        });
    }

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <UserCog />
                        </span>
                        Your details
                    </div>
                    <div className="subtitle">
                        Your name is stamped on every action in the audit trail; your email is how
                        you sign in
                    </div>
                </div>
                <span
                    className={`status-pill ${account.role === 'super_admin' ? 'st-info' : 'st-active'}`}
                >
                    <span className="dot" aria-hidden />
                    {account.roleLabel}
                </span>
            </div>

            <div className="card-body">
                <div className="list-row" style={{ border: 'none', paddingTop: 0 }}>
                    <div className="cell-avatar" aria-hidden>
                        {initials(form.data.name.trim() === '' ? account.name : form.data.name)}
                    </div>
                    <div className="lr-main">
                        <div className="lr-title" dir="auto">
                            {form.data.name.trim() === '' ? account.name : form.data.name.trim()}
                        </div>
                        <div className="lr-sub ltr">{form.data.email}</div>
                    </div>
                </div>

                <div className="divider" />

                <form onSubmit={submit} noValidate>
                    <div className="form-field">
                        <label htmlFor="acct-name">
                            Full name <span className="req">*</span>
                        </label>
                        <input
                            id="acct-name"
                            className={`form-input${form.errors.name ? ' error' : ''}`}
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            autoComplete="name"
                            aria-invalid={Boolean(form.errors.name)}
                            aria-describedby={
                                form.errors.name ? 'acct-name-error' : 'acct-name-hint'
                            }
                        />
                        {form.errors.name ? (
                            <div className="field-error" id="acct-name-error">
                                {form.errors.name}
                            </div>
                        ) : (
                            <div className="field-hint" id="acct-name-hint">
                                Audit rows already written keep the name you were signed in as at
                                the time — the trail is append-only.
                            </div>
                        )}
                    </div>

                    <div className="form-field">
                        <label htmlFor="acct-email">
                            Email <span className="req">*</span>
                        </label>
                        <input
                            id="acct-email"
                            type="email"
                            className={`form-input${form.errors.email ? ' error' : ''}`}
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            autoComplete="email"
                            aria-invalid={Boolean(form.errors.email)}
                            aria-describedby={
                                form.errors.email ? 'acct-email-error' : 'acct-email-hint'
                            }
                        />
                        {form.errors.email ? (
                            <div className="field-error" id="acct-email-error">
                                {form.errors.email}
                            </div>
                        ) : (
                            <div className="field-hint" id="acct-email-hint">
                                Must be unique across all Console accounts. Your password does not
                                change with it.
                            </div>
                        )}
                    </div>

                    {emailChanged && (
                        <>
                            <div className="note warn">
                                <ShieldAlert aria-hidden />
                                <div>
                                    You are changing the address you sign in with. There is no email
                                    reset on the Console, so if this address is wrong you will need
                                    a super admin to put it back.
                                </div>
                            </div>

                            <div className="form-field" style={{ marginTop: 14 }}>
                                <label htmlFor="acct-current">
                                    Current password <span className="req">*</span>
                                </label>
                                <input
                                    id="acct-current"
                                    type="password"
                                    className={`form-input${form.errors.current_password ? ' error' : ''}`}
                                    value={form.data.current_password}
                                    onChange={(e) =>
                                        form.setData('current_password', e.target.value)
                                    }
                                    autoComplete="current-password"
                                    aria-invalid={Boolean(form.errors.current_password)}
                                    aria-describedby={
                                        form.errors.current_password
                                            ? 'acct-current-error'
                                            : 'acct-current-hint'
                                    }
                                />
                                {form.errors.current_password ? (
                                    <div className="field-error" id="acct-current-error">
                                        {form.errors.current_password}
                                    </div>
                                ) : (
                                    <div className="field-hint" id="acct-current-hint">
                                        Required only because the email is changing — a name on its
                                        own does not need it.
                                    </div>
                                )}
                            </div>
                        </>
                    )}

                    <div className="wizard-foot">
                        <span className="field-hint" style={{ alignSelf: 'center', marginTop: 0 }}>
                            {dirty ? 'Unsaved changes' : 'Nothing to save'}
                        </span>
                        <button
                            type="submit"
                            className="btn-add"
                            disabled={form.processing || !dirty}
                        >
                            <Save aria-hidden />
                            {form.processing ? 'Saving…' : 'Save details'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
