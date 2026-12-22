import { Head, useForm } from '@inertiajs/react';
import { ArrowRight, Building2, LogIn, MessagesSquare, TriangleAlert } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { ThemeSwitcher } from '@/Components/app-shell/ThemeSwitcher';
import { QmsMark } from '@/Components/brand/Logo';
import { ToggleRow } from '@/Components/ui/ToggleRow';

/**
 * Platform Console sign-in — `designs/01_console_login.html`.
 *
 * Deliberately built from the design system's own classes with no UI-library imports:
 * this is an unauthenticated page on the critical path, so it must not drag Radix, a
 * chart library or a motion runtime into its chunk.
 */

interface LoginProps {
    /** What the Console manages, in real numbers. All zero → a fresh install, or a cache outage. */
    stats: { organizations: number; standards: number; consultants: number };
    /** `config('session.lifetime')`, in minutes. */
    sessionLifetime: number;
}

const FEATURES = [
    {
        icon: Building2,
        tone: 'primary',
        title: 'Quality systems, built without code',
        text: 'Standard → department → process → activity → fields and formulas — configured, never programmed.',
    },
    {
        icon: TriangleAlert,
        tone: 'warn',
        title: 'Findings that close the loop',
        text: 'Every finding raises a corrective action and an assigned task, and cannot close before verification.',
    },
    {
        icon: MessagesSquare,
        tone: 'ok',
        title: 'A consultant beside every client',
        text: 'Notes and recommendations from QMS consultants surface inside the organization’s own workspace.',
    },
] as const;

/** "2 hours" / "90 minutes" — the real session window, never a hardcoded claim. */
function sessionWindow(minutes: number): string {
    if (minutes <= 0) {
        return 'the configured window';
    }
    if (minutes % 60 !== 0) {
        return `${minutes} minutes`;
    }
    const hours = minutes / 60;

    return hours === 1 ? '1 hour' : `${hours} hours`;
}

export default function Login({ stats, sessionLifetime }: LoginProps) {
    const form = useForm({ email: '', password: '', remember: true });
    const [shake, setShake] = useState(false);

    // Hidden on a fresh install (and if the stats cache is unreachable) rather than
    // showing three confident zeros.
    const hasStats = stats.organizations + stats.standards + stats.consultants > 0;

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
            <Head title="Console sign in" />

            <div className="topbar">
                <ThemeSwitcher />
                <a className="btn-secondary" href="/">
                    Back to website <ArrowRight aria-hidden />
                </a>
            </div>

            <div className="auth-wrap">
                <div className="auth-side">
                    <div>
                        <div className="auth-brand" style={{ marginBottom: 34 }}>
                            <div className="brand-mark lg">
                                <QmsMark className="size-7" />
                            </div>
                            <div>
                                <div
                                    style={{
                                        fontFamily: 'var(--font-display)',
                                        fontSize: 22,
                                        fontWeight: 800,
                                        color: 'var(--ink)',
                                    }}
                                >
                                    QMS Platform
                                </div>
                                <div
                                    style={{
                                        fontSize: 12.5,
                                        color: 'var(--muted)',
                                        fontWeight: 500,
                                    }}
                                >
                                    Quality management for client organizations
                                </div>
                            </div>
                        </div>

                        {FEATURES.map((feature) => (
                            <div className="feature-row" key={feature.title}>
                                <div className={`sq-ic ${feature.tone}`}>
                                    <feature.icon aria-hidden />
                                </div>
                                <div>
                                    <div className="ft">{feature.title}</div>
                                    <div className="fs">{feature.text}</div>
                                </div>
                            </div>
                        ))}

                        {hasStats && (
                            <div className="kpi-strip">
                                <div className="ks">
                                    <div className="v">{stats.organizations}</div>
                                    <div className="l">Orgs</div>
                                </div>
                                <div className="ks">
                                    <div className="v">{stats.standards}</div>
                                    <div className="l">Standards</div>
                                </div>
                                <div className="ks">
                                    <div className="v">{stats.consultants}</div>
                                    <div className="l">Consultants</div>
                                </div>
                            </div>
                        )}
                    </div>

                    <div style={{ fontSize: 11.5, color: 'var(--muted)' }}>
                        © {new Date().getFullYear()} QMS Platform. All rights reserved.
                    </div>
                </div>

                <div className="auth-main">
                    <form
                        className={`auth-card fade-up${shake ? ' shake' : ''}`}
                        onSubmit={submit}
                        noValidate
                    >
                        <div className="auth-brand">
                            <div className="brand-mark">
                                <QmsMark className="size-5" />
                            </div>
                            <div>
                                <div style={{ fontSize: 15, fontWeight: 800, color: 'var(--ink)' }}>
                                    QMS
                                </div>
                                <div
                                    style={{
                                        fontFamily: 'var(--font-mono)',
                                        fontSize: 10.5,
                                        fontWeight: 700,
                                        letterSpacing: '.08em',
                                        color: 'var(--muted)',
                                    }}
                                >
                                    PLATFORM CONSOLE
                                </div>
                            </div>
                        </div>

                        <h1 className="auth-title">Sign in to the console</h1>
                        <p className="auth-sub">
                            For QMS staff only: manage client organizations, consultants and the
                            standards catalog.
                        </p>

                        <div className="form-field">
                            <label htmlFor="email">
                                Email <span className="req">*</span>
                            </label>
                            <input
                                id="email"
                                type="email"
                                autoComplete="username"
                                className={`form-input${form.errors.email ? ' error' : ''}`}
                                placeholder="name@company.com"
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
                            <input
                                id="password"
                                type="password"
                                autoComplete="current-password"
                                className={`form-input${form.errors.password ? ' error' : ''}`}
                                placeholder="••••••••"
                                value={form.data.password}
                                onChange={(event) => form.setData('password', event.target.value)}
                                aria-invalid={Boolean(form.errors.password)}
                                aria-describedby={
                                    form.errors.password ? 'password-error' : 'password-hint'
                                }
                            />
                            {form.errors.password ? (
                                <div className="field-error" id="password-error">
                                    {form.errors.password}
                                </div>
                            ) : (
                                <div className="field-hint" id="password-hint">
                                    Forgot your password? Ask a super admin to reset it.
                                </div>
                            )}
                        </div>

                        <div style={{ marginTop: 16 }}>
                            <ToggleRow
                                label="Keep me signed in"
                                description={`Sessions close automatically after ${sessionWindow(sessionLifetime)} either way`}
                                checked={form.data.remember}
                                onChange={(checked) => form.setData('remember', checked)}
                            />
                        </div>

                        <button
                            type="submit"
                            className="btn-primary"
                            style={{ marginTop: 20 }}
                            disabled={form.processing}
                        >
                            <LogIn aria-hidden />
                            {form.processing ? 'Signing in…' : 'Sign in'}
                        </button>

                        <p className="auth-foot">
                            Signing in accepts the usage policy and audit-log retention.
                        </p>
                    </form>
                </div>
            </div>
        </>
    );
}
