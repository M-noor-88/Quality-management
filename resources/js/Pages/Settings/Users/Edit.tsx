import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Info, KeyRound, Power, UserCog } from 'lucide-react';
import type { FormEvent } from 'react';

import { DepartmentPicker, RoleSelect } from '@/Components/access/UserFormFields';
import { AppLayout } from '@/Layouts/AppLayout';
import { initials } from '@/lib/initials';

interface Option {
    id: number;
    name: string;
}

interface EditProps {
    user: {
        id: number;
        name: string;
        email: string;
        role_id: number;
        status: string;
        department_ids: number[];
    };
    roles: Option[];
    departments: Option[];
}

/**
 * Edit a user — role, department scope and account status, plus an optional password reset.
 *
 * Suspending is the reversible way to stop someone: the account and everything they authored stay
 * put, so the name on an old record still resolves. Deleting is on the index, and is not.
 */
export default function Edit({ user, roles, departments }: EditProps) {
    const form = useForm<{
        name: string;
        email: string;
        password: string;
        password_confirmation: string;
        role_id: number;
        status: string;
        department_ids: number[];
    }>({
        name: user.name,
        email: user.email,
        password: '',
        password_confirmation: '',
        role_id: user.role_id,
        status: user.status,
        department_ids: user.department_ids,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.put(`/settings/users/${user.id}`);
    }

    return (
        <AppLayout
            breadcrumbs={[
                { label: 'Settings' },
                { label: 'Users', href: '/settings/users' },
                { label: user.name },
            ]}
        >
            <Head title={`Edit ${user.name}`} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">{user.name}</div>
                    <div className="page-subtitle ltr">{user.email}</div>
                </div>
                <div className="page-actions">
                    <span className={`status-pill ${form.data.status === 'active' ? 'st-active' : 'st-pending'}`}>
                        <span className="dot" aria-hidden />
                        {form.data.status === 'active' ? 'Active' : 'Suspended'}
                    </span>
                    <Link className="toolbar-btn" href="/settings/users">
                        <ArrowLeft aria-hidden /> Back to users
                    </Link>
                </div>
            </div>

            <div className="grid-2">
                <div className="card">
                    <div className="card-header">
                        <div className="card-title-block">
                            <div className="title">
                                <span className="title-ic" aria-hidden>
                                    <UserCog />
                                </span>
                                Account details
                            </div>
                            <div className="subtitle">Changes take effect on this person&rsquo;s next request</div>
                        </div>
                        <div
                            className={`cell-avatar${form.data.status === 'active' ? '' : ' suspended'}`}
                            style={{ background: 'var(--primary)' }}
                            aria-hidden
                        >
                            {initials(user.name)}
                        </div>
                    </div>
                    <div className="card-body">
                        <form onSubmit={submit} noValidate>
                            <div className="form-row">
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
                                    />
                                    {form.errors.name && <div className="field-error">{form.errors.name}</div>}
                                </div>

                                <div className="form-field">
                                    <label htmlFor="email">
                                        Work email <span className="req">*</span>
                                    </label>
                                    <input
                                        id="email"
                                        type="email"
                                        className={`form-input ltr${form.errors.email ? ' error' : ''}`}
                                        value={form.data.email}
                                        onChange={(e) => form.setData('email', e.target.value)}
                                        aria-invalid={Boolean(form.errors.email)}
                                    />
                                    {form.errors.email && <div className="field-error">{form.errors.email}</div>}
                                </div>
                            </div>

                            <div className="form-row" style={{ marginTop: 14 }}>
                                <div style={{ minWidth: 0 }}>
                                    <RoleSelect
                                        roles={roles}
                                        value={form.data.role_id}
                                        error={form.errors.role_id}
                                        onChange={(value) => form.setData('role_id', value)}
                                    />
                                </div>

                                <div className="form-field">
                                    <label htmlFor="status">Account status</label>
                                    <select
                                        id="status"
                                        className={`form-select${form.errors.status ? ' error' : ''}`}
                                        value={form.data.status}
                                        onChange={(e) => form.setData('status', e.target.value)}
                                        aria-invalid={Boolean(form.errors.status)}
                                    >
                                        <option value="active">Active — can sign in</option>
                                        <option value="suspended">Suspended — cannot sign in</option>
                                    </select>
                                    {form.errors.status ? (
                                        <div className="field-error">{form.errors.status}</div>
                                    ) : (
                                        <div className="field-hint">
                                            Suspending keeps the account and everything they authored.
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div style={{ marginTop: 14 }}>
                                <DepartmentPicker
                                    departments={departments}
                                    selected={form.data.department_ids}
                                    onToggle={(id, checked) =>
                                        form.setData(
                                            'department_ids',
                                            checked
                                                ? [...form.data.department_ids, id]
                                                : form.data.department_ids.filter((d) => d !== id),
                                        )
                                    }
                                />
                            </div>

                            <div className="form-row" style={{ marginTop: 14 }}>
                                <div className="form-field">
                                    <label htmlFor="password">New password</label>
                                    <input
                                        id="password"
                                        type="password"
                                        autoComplete="new-password"
                                        className={`form-input${form.errors.password ? ' error' : ''}`}
                                        value={form.data.password}
                                        onChange={(e) => form.setData('password', e.target.value)}
                                        aria-invalid={Boolean(form.errors.password)}
                                    />
                                    {form.errors.password ? (
                                        <div className="field-error">{form.errors.password}</div>
                                    ) : (
                                        <div className="field-hint">Leave both boxes empty to keep the current one.</div>
                                    )}
                                </div>

                                <div className="form-field">
                                    <label htmlFor="password_confirmation">Confirm new password</label>
                                    <input
                                        id="password_confirmation"
                                        type="password"
                                        autoComplete="new-password"
                                        className="form-input"
                                        value={form.data.password_confirmation}
                                        onChange={(e) =>
                                            form.setData('password_confirmation', e.target.value)
                                        }
                                    />
                                </div>
                            </div>

                            <div className="wizard-foot" style={{ marginTop: 18 }}>
                                <Link className="btn-secondary" href="/settings/users">
                                    Cancel
                                </Link>
                                <button type="submit" className="btn-add" disabled={form.processing}>
                                    {form.processing ? 'Saving…' : 'Save changes'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Power />
                                    </span>
                                    Suspend, don&rsquo;t delete
                                </div>
                                <div className="subtitle">The reversible way to stop someone</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div style={{ fontSize: 12.5, color: 'var(--ink-soft)', lineHeight: 1.85 }}>
                                A suspended account cannot sign in, but the person stays on the roster
                                and every record, finding and comment they wrote keeps their name.
                                Deleting is permanent and leaves their assigned tasks needing a new owner.
                            </div>
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <KeyRound />
                                    </span>
                                    Resetting a password
                                </div>
                                <div className="subtitle">You set it; the platform sends no mail</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="note info">
                                <Info aria-hidden />
                                <div>
                                    Type a new password above and relay it through a channel you trust.
                                    Leaving both password boxes empty saves the rest of the form and
                                    leaves their current password untouched.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
