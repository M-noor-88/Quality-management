import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Building2, Info, Save, ShieldCheck, TriangleAlert, UserCog } from 'lucide-react';
import { type FormEvent } from 'react';

import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { ConsultantDetail } from '@/types';

interface EditProps {
    consultant: ConsultantDetail;
    assignedCount: number;
}

/**
 * Edit a consultant's name and email. Nothing else is editable here on purpose: the role is fixed
 * (a consultant never becomes a super admin by way of a form), activation has its own confirmed
 * toggle on the profile, and a password is only ever issued as a one-time credential.
 *
 * A live preview sits beside the form because both fields are load-bearing — the name is stamped
 * on every recommendation they have already written, and the email is how they sign in.
 */
export default function Edit({ consultant, assignedCount }: EditProps) {
    const form = useForm({ name: consultant.name, email: consultant.email });

    const emailChanged = form.data.email.trim() !== consultant.email;
    const nameChanged = form.data.name.trim() !== consultant.name;

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put(`/consultants/${consultant.id}`);
    }

    const previewName = form.data.name.trim() === '' ? consultant.name : form.data.name.trim();

    return (
        <PlatformLayout
            breadcrumbs={[
                { label: 'Consultants', href: '/consultants' },
                { label: consultant.name, href: `/consultants/${consultant.id}` },
                { label: 'Edit' },
            ]}
        >
            <Head title={`Edit ${consultant.name}`} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Edit consultant</div>
                    <div className="page-subtitle">
                        Correct the name or email on this account. Role, activation and password are
                        managed elsewhere.
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="toolbar-btn" href={`/consultants/${consultant.id}`}>
                        <ArrowLeft aria-hidden /> Back to profile
                    </Link>
                </div>
            </div>

            <form onSubmit={submit} noValidate>
                <div className="grid-2">
                    <div className="stack">
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <UserCog />
                                        </span>
                                        Consultant details
                                    </div>
                                    <div className="subtitle">
                                        Both fields are visible to clients — the name on every
                                        recommendation, the email on the sign-in
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="form-field">
                                    <label htmlFor="name">
                                        Full name <span className="req">*</span>
                                    </label>
                                    <input
                                        id="name"
                                        className={`form-input${form.errors.name ? ' error' : ''}`}
                                        value={form.data.name}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                        aria-invalid={Boolean(form.errors.name)}
                                        aria-describedby={form.errors.name ? 'name-error' : 'name-hint'}
                                    />
                                    {form.errors.name ? (
                                        <div className="field-error" id="name-error">
                                            {form.errors.name}
                                        </div>
                                    ) : (
                                        <div className="field-hint" id="name-hint">
                                            Recommendations already written keep the name they were
                                            signed with at the time.
                                        </div>
                                    )}
                                </div>

                                <div className="form-field" style={{ marginTop: 14 }}>
                                    <label htmlFor="email">
                                        Email <span className="req">*</span>
                                    </label>
                                    <input
                                        id="email"
                                        type="email"
                                        className={`form-input${form.errors.email ? ' error' : ''}`}
                                        value={form.data.email}
                                        onChange={(e) => form.setData('email', e.target.value)}
                                        aria-invalid={Boolean(form.errors.email)}
                                        aria-describedby={form.errors.email ? 'email-error' : 'email-hint'}
                                    />
                                    {form.errors.email ? (
                                        <div className="field-error" id="email-error">
                                            {form.errors.email}
                                        </div>
                                    ) : (
                                        <div className="field-hint" id="email-hint">
                                            Must be unique across all Console accounts.
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>

                        {emailChanged && (
                            <div className="note warn">
                                <TriangleAlert aria-hidden />
                                <div>
                                    Changing the email changes how this consultant signs in. Their
                                    password is unchanged — tell them the new address before they next
                                    try to log in.
                                </div>
                            </div>
                        )}

                        <div className="wizard-foot">
                            <Link className="btn-secondary" href={`/consultants/${consultant.id}`}>
                                Cancel
                            </Link>
                            <button
                                type="submit"
                                className="btn-add"
                                disabled={form.processing || (!nameChanged && !emailChanged)}
                            >
                                <Save aria-hidden />
                                {form.processing ? 'Saving…' : 'Save changes'}
                            </button>
                        </div>
                    </div>

                    <div className="stack">
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <ShieldCheck />
                                        </span>
                                        Preview
                                    </div>
                                    <div className="subtitle">How the account will read on the roster</div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="list-row" style={{ border: 'none', paddingTop: 0 }}>
                                    <div
                                        className={`cell-avatar${consultant.isActive ? '' : ' offline'}`}
                                        style={{ background: 'var(--accent)' }}
                                        aria-hidden
                                    >
                                        {initials(previewName)}
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">{previewName}</div>
                                        <div className="lr-sub ltr">{form.data.email}</div>
                                    </div>
                                    <span
                                        className={`status-pill ${consultant.isActive ? 'st-active' : 'st-inactive'}`}
                                    >
                                        <span className="dot" aria-hidden />
                                        {consultant.isActive ? 'Active' : 'Inactive'}
                                    </span>
                                </div>

                                <div className="divider" />

                                <div className="info-grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
                                    <div className="info-item">
                                        <div className="il">ROLE</div>
                                        <div className="iv">Consultant</div>
                                    </div>
                                    <div className="info-item">
                                        <div className="il">JOINED</div>
                                        <div className="iv mono">{formatDate(consultant.createdAt)}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <Info />
                                        </span>
                                        Not editable here
                                    </div>
                                    <div className="subtitle">And where each one lives instead</div>
                                </div>
                            </div>
                            <div className="card-body" style={{ paddingTop: 6 }}>
                                <div className="list-row">
                                    <div className="sq-ic warn" aria-hidden>
                                        <ShieldCheck />
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">Role</div>
                                        <div className="lr-sub">
                                            Fixed at Consultant. A super admin is created separately.
                                        </div>
                                    </div>
                                </div>
                                <div className="list-row">
                                    <div className="sq-ic warn" aria-hidden>
                                        <UserCog />
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">Activation and password</div>
                                        <div className="lr-sub">
                                            Both on the profile — deactivation is confirmed, and a
                                            password is only ever issued once.
                                        </div>
                                    </div>
                                </div>
                                <div className="list-row">
                                    <div className="sq-ic primary" aria-hidden>
                                        <Building2 />
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">
                                            Client assignments ({assignedCount})
                                        </div>
                                        <div className="lr-sub">
                                            Managed from each organization’s profile, so both sides of
                                            the change are audited.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </PlatformLayout>
    );
}
