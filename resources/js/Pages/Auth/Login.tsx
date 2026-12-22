import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Eye, EyeOff, KeyRound, LogIn } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { ThemeSwitcher } from '@/Components/app-shell/ThemeSwitcher';
import { QmsMark } from '@/Components/brand/Logo';
import { ToggleRow } from '@/Components/ui/ToggleRow';
import type { SharedProps } from '@/types';

/**
 * Workspace sign-in — `designs/12_ws_login.html` (archetype E: a floating `topbar` over a
 * centred `solo-wrap`, no app shell).
 *
 * Like the Console sign-in this is an unauthenticated page on the critical path, so it is
 * built from the design system's own classes and pulls in no UI library, chart runtime or
 * motion package.
 *
 * The card names the organization before it asks for anything: this page is served from the
 * tenant's own subdomain, so `tenant` is always present in the shared props, and a user who
 * lands on the wrong workspace should be able to tell at a glance.
 */
export default function Login() {
    const { tenant } = usePage<SharedProps>().props;
    const form = useForm({ email: '', password: '', remember: true });
    const [showPassword, setShowPassword] = useState(false);
    const [shake, setShake] = useState(false);

    // The address the user is actually on. Preferred over the stored slug because it is the
    // whole host — the thing they'd compare against the invitation they were sent.
    const workspaceHost =
        typeof window === 'undefined' ? (tenant?.slug ?? '') : window.location.host;

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/login', {
            onError: () => {
                setShake(true);
                window.setTimeout(() => setShake(false), 420);
            },
            onFinish: () => form.reset('password'),
        });
    }

    return (
        <>
            <Head title="Sign in" />

            <div className="topbar">
                <ThemeSwitcher />
            </div>

            <div className="solo-wrap">
                <form
                    className={`auth-card fade-up${shake ? ' shake' : ''}`}
                    style={{ maxWidth: 440, textAlign: 'center' }}
                    onSubmit={submit}
                    noValidate
                >
                    <div className="brand-mark lg" style={{ margin: '0 auto 18px' }}>
                        <QmsMark className="size-7" />
                    </div>

                    {workspaceHost !== '' && (
                        <div className="org-badge" style={{ marginBottom: 14 }}>
                            {workspaceHost}
                        </div>
                    )}

                    <h1 className="auth-title">{tenant?.name ?? 'Your workspace'}</h1>
                    <p className="auth-sub">
                        Your QMS workspace for running the quality system. Sign in with your work
                        email and the password your organization’s admin gave you.
                    </p>

                    <div style={{ textAlign: 'start' }}>
                        <div className="form-field">
                            <label htmlFor="email">
                                Email <span className="req">*</span>
                            </label>
                            <input
                                id="email"
                                type="email"
                                autoComplete="username"
                                className={`form-input${form.errors.email ? ' error' : ''}`}
                                placeholder="name@example.com"
                                value={form.data.email}
                                onChange={(event) => form.setData('email', event.target.value)}
                                aria-invalid={Boolean(form.errors.email)}
                                aria-describedby={form.errors.email ? 'email-error' : undefined}
                            />
                            {form.errors.email && (
                                <div className="field-error" id="email-error">
                                    {form.errors.email}
                                </div>
                            )}
                        </div>

                        <div className="form-field" style={{ marginTop: 14 }}>
                            <label htmlFor="password">
                                Password <span className="req">*</span>
                            </label>
                            <div style={{ position: 'relative' }}>
                                <input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    autoComplete="current-password"
                                    className={`form-input${form.errors.password ? ' error' : ''}`}
                                    style={{ paddingInlineEnd: 44 }}
                                    placeholder="••••••••"
                                    value={form.data.password}
                                    onChange={(event) =>
                                        form.setData('password', event.target.value)
                                    }
                                    aria-invalid={Boolean(form.errors.password)}
                                    aria-describedby={
                                        form.errors.password ? 'password-error' : 'password-hint'
                                    }
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((visible) => !visible)}
                                    aria-label={showPassword ? 'Hide password' : 'Show password'}
                                    style={{
                                        position: 'absolute',
                                        insetInlineEnd: 0,
                                        top: 0,
                                        bottom: 0,
                                        width: 42,
                                        display: 'grid',
                                        placeItems: 'center',
                                        background: 'none',
                                        border: 0,
                                        cursor: 'pointer',
                                        color: 'var(--muted)',
                                    }}
                                >
                                    {showPassword ? (
                                        <EyeOff aria-hidden width={17} height={17} />
                                    ) : (
                                        <Eye aria-hidden width={17} height={17} />
                                    )}
                                </button>
                            </div>
                            {form.errors.password ? (
                                <div className="field-error" id="password-error">
                                    {form.errors.password}
                                </div>
                            ) : (
                                <div className="field-hint" id="password-hint">
                                    First time here? Use the temporary password, then change it from
                                    your account settings.
                                </div>
                            )}
                        </div>

                        <div style={{ marginTop: 16 }}>
                            <ToggleRow
                                label="Keep me signed in"
                                description="On a shared device, leave this off"
                                checked={form.data.remember}
                                onChange={(checked) => form.setData('remember', checked)}
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        className="btn-primary"
                        style={{ marginTop: 20 }}
                        disabled={form.processing}
                    >
                        <LogIn aria-hidden />
                        {form.processing ? 'Signing in…' : 'Sign in to your workspace'}
                    </button>

                    <div className="note info" style={{ marginTop: 18, textAlign: 'start' }}>
                        <KeyRound aria-hidden />
                        <div>
                            Forgotten your password?{' '}
                            <Link href="/forgot-password">Email yourself a reset link</Link>, or ask
                            your organization’s admin to issue a new temporary one from the Users
                            page.
                        </div>
                    </div>

                    <p className="auth-foot">Powered by QMS Platform</p>
                </form>
            </div>
        </>
    );
}
