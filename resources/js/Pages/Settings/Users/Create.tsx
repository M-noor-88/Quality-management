import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Info, KeyRound, ShieldCheck, UserPlus } from 'lucide-react';
import type { FormEvent } from 'react';

import { DepartmentPicker, RoleSelect } from '@/Components/access/UserFormFields';
import { AppLayout } from '@/Layouts/AppLayout';

interface Option {
    id: number;
    name: string;
}

/**
 * Add a user — the form half of `designs/33_users.html`, rebuilt on the design system's
 * `.form-field` / `.form-row` contract.
 *
 * Phase 1 sends no mail, so the administrator sets the first password here and relays it by hand;
 * that is why the field is on the form at all rather than behind an invitation flow.
 */
export default function Create({ roles, departments }: { roles: Option[]; departments: Option[] }) {
    const form = useForm<{
        name: string;
        email: string;
        password: string;
        password_confirmation: string;
        role_id: number | '';
        department_ids: number[];
    }>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role_id: '',
        department_ids: [],
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/settings/users');
    }

    return (
        <AppLayout breadcrumbs={[{ label: 'Settings' }, { label: 'Users', href: '/settings/users' }, { label: 'New' }]}>
            <Head title="Add user" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Add user</div>
                    <div className="page-subtitle">
                        Create the account, then give it a role and the departments it works in.
                    </div>
                </div>
                <div className="page-actions">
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
                                    <UserPlus />
                                </span>
                                Account details
                            </div>
                            <div className="subtitle">
                                The name shown on every record, task and finding this person touches
                            </div>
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
                                        placeholder="e.g. Noura Al-Shammari"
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
                                        placeholder="name@company.test"
                                        value={form.data.email}
                                        onChange={(e) => form.setData('email', e.target.value)}
                                        aria-invalid={Boolean(form.errors.email)}
                                    />
                                    {form.errors.email && <div className="field-error">{form.errors.email}</div>}
                                </div>
                            </div>

                            <div className="form-row" style={{ marginTop: 14 }}>
                                <div className="form-field">
                                    <label htmlFor="password">
                                        Password <span className="req">*</span>
                                    </label>
                                    <input
                                        id="password"
                                        type="password"
                                        autoComplete="new-password"
                                        className={`form-input${form.errors.password ? ' error' : ''}`}
                                        value={form.data.password}
                                        onChange={(e) => form.setData('password', e.target.value)}
                                        aria-invalid={Boolean(form.errors.password)}
                                    />
                                    {form.errors.password && (
                                        <div className="field-error">{form.errors.password}</div>
                                    )}
                                </div>

                                <div className="form-field">
                                    <label htmlFor="password_confirmation">
                                        Confirm password <span className="req">*</span>
                                    </label>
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

                            <div style={{ marginTop: 14 }}>
                                <RoleSelect
                                    roles={roles}
                                    value={form.data.role_id}
                                    error={form.errors.role_id}
                                    onChange={(value) => form.setData('role_id', value)}
                                />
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

                            <div className="note info" style={{ marginTop: 16 }}>
                                <Info aria-hidden />
                                <div>
                                    The role decides <b>what</b> this person may do; their departments
                                    decide <b>where</b>. Only an administrator is exempt from department
                                    scoping.
                                </div>
                            </div>

                            <div className="wizard-foot" style={{ marginTop: 18 }}>
                                <Link className="btn-secondary" href="/settings/users">
                                    Cancel
                                </Link>
                                <button type="submit" className="btn-add" disabled={form.processing}>
                                    <UserPlus aria-hidden />
                                    {form.processing ? 'Creating…' : 'Create user'}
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
                                        <ShieldCheck />
                                    </span>
                                    What each role can do
                                </div>
                                <div className="subtitle">Fixed per role — there are no per-person permissions</div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            {ROLE_GUIDE.map((entry) => (
                                <div className="list-row" key={entry.role}>
                                    <div className="sq-ic primary" aria-hidden>
                                        <ShieldCheck />
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">{entry.role}</div>
                                        <div className="lr-sub">{entry.text}</div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <KeyRound />
                                    </span>
                                    About the first password
                                </div>
                                <div className="subtitle">Relay it yourself — the platform sends no mail</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div style={{ fontSize: 12.5, color: 'var(--ink-soft)', lineHeight: 1.85 }}>
                                Set a password here and hand it over in person or through a channel you
                                trust. The new user can change it from the sign-in screen&rsquo;s
                                password-reset link at any time.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

/** The five fixed roles and what each is for — mirrors RoleSlug::permissions(), not a re-statement of it. */
const ROLE_GUIDE = [
    { role: 'Administrator', text: 'Builds the quality system and manages users. Not department-scoped.' },
    { role: 'Manager', text: 'Approves and closes findings inside their own departments.' },
    { role: 'Auditor', text: 'Raises findings and enters records, but never approves or closes.' },
    { role: 'Contributor', text: 'Enters records and edits their own, with evidence uploads.' },
    { role: 'Viewer', text: 'Reads their departments and the dashboards. Changes nothing.' },
] as const;
