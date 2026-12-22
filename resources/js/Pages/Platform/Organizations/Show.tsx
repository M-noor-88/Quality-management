import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Archive,
    ArrowLeft,
    CircleAlert,
    CircleCheck,
    CirclePause,
    Clock,
    Copy,
    ExternalLink,
    Globe,
    Info,
    KeyRound,
    LayoutDashboard,
    LogIn,
    ScrollText,
    Settings2,
    ShieldCheck,
    TrendingUp,
    TriangleAlert,
    UserPlus,
    Users,
    X,
} from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import { toast } from 'sonner';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { OrgLogoUpload } from '@/Components/platform/OrgLogoUpload';
import { ORG_STATUS, OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';
import { useConfirm } from '@/Components/ui/confirm';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate, formatDateTime } from '@/lib/dates';
import { initials } from '@/lib/initials';
import { ACTION_LABEL } from '@/lib/platform';
import type { ConsultantOption, Organization, OrganizationMetrics, SharedProps } from '@/types';

interface ShowProps {
    organization: Organization & { suspendedReason: string | null; suspendedAt: string | null };
    metrics: OrganizationMetrics;
    workspaceUrl: string;
    loginUrl: string;
    canManage: boolean;
    provisioned: boolean;
    hasAdmin: boolean;
    consultants: ConsultantOption[];
    assignedConsultantIds: number[];
    auditLog: Array<{
        id: number;
        action: string;
        actor: string | null;
        properties: Record<string, unknown> | null;
        createdAt: string | null;
    }>;
}

/** How recent each audited event reads on the timeline: a good outcome, a caution, or neutral. */
const AUDIT_TONE: Record<string, string> = {
    created_tenant: ' ok',
    created_admin: ' ok',
    activated_tenant: ' ok',
    suspended_tenant: ' warn',
    archived_tenant: ' warn',
    reset_password: ' warn',
    unassigned_consultant: ' warn',
};

/* The account-state dot in the avatar corner now lives in `OrgAvatar`, which every place that
   draws an organization's mark goes through — the mapping was duplicated in three files and one
   copy had already drifted. */

/** How many events the profile shows before deferring to the full audit log. */
const TIMELINE_LIMIT = 8;

/** A short human detail from an audit row's properties (reason / email / consultant), when present. */
function auditDetail(properties: Record<string, unknown> | null): string | null {
    if (properties === null) {
        return null;
    }
    for (const key of ['reason', 'consultant_name', 'email', 'name']) {
        const value = properties[key];
        if (typeof value === 'string' && value.trim() !== '') {
            return value;
        }
    }

    return null;
}

/**
 * A client organization's profile — `designs/05_console_org_profile.html` (archetype C).
 *
 * Identity and the rollups up top, then two columns: what this client *has* on the left
 * (workspace access, management systems, consultants, recorded activity) and what a super
 * admin can *do* on the right (suspend, archive, admin credentials).
 *
 * Every capability gate is the server's: `canManage` mirrors the `abort_unless` on each
 * endpoint, and `provisioned` / `hasAdmin` are read from the payload rather than guessed.
 */
export default function Show({
    organization,
    metrics,
    workspaceUrl,
    loginUrl,
    canManage,
    provisioned,
    hasAdmin,
    consultants,
    assignedConsultantIds,
    auditLog,
}: ShowProps) {
    const { props } = usePage<SharedProps>();
    const temp = props.flash.temporaryPassword;
    const [reason, setReason] = useState('');
    const confirm = useConfirm();

    const assignForm = useForm<{ consultant_id: number | '' }>({ consultant_id: '' });
    const assigned = consultants.filter((c) => assignedConsultantIds.includes(c.id));
    // Only active consultants can be newly assigned; an already-assigned (possibly deactivated) one
    // still shows in the assigned list above so it can be removed.
    const unassigned = consultants.filter(
        (c) => !assignedConsultantIds.includes(c.id) && c.isActive,
    );

    function assignConsultant(e: FormEvent) {
        e.preventDefault();
        assignForm.post(`/organizations/${organization.slug}/consultants`, {
            preserveScroll: true,
            onSuccess: () => assignForm.reset(),
        });
    }

    function unassignConsultant(id: number) {
        router.delete(`/organizations/${organization.slug}/consultants/${id}`, {
            preserveScroll: true,
        });
    }

    // Onboarding queues schema provisioning, so the page can load mid-provision. Poll until
    // the workspace is ready, then the controls below unlock without a manual refresh.
    useEffect(() => {
        if (provisioned) return;
        const id = window.setInterval(() => router.reload(), 3000);
        return () => window.clearInterval(id);
    }, [provisioned]);

    const base = `/organizations/${organization.slug}`;
    // Display host without scheme/trailing slash, e.g. "acme.localhost:8000".
    const workspaceHost = workspaceUrl.replace(/^https?:\/\//, '').replace(/\/$/, '');
    const adminForm = useForm({ name: '', email: '' });

    function createAdmin(e: FormEvent) {
        e.preventDefault();
        adminForm.post(`${base}/create-admin`, { preserveScroll: true });
    }

    const post = async (path: string, confirmText?: string) => {
        if (confirmText) {
            const ok = await confirm({
                title: confirmText,
                confirmLabel: 'Continue',
                destructive: path !== '/activate',
            });
            if (!ok) return;
        }
        router.post(`${base}${path}`, path === '/suspend' ? { reason } : {}, {
            preserveScroll: true,
        });
    };

    async function copy(value: string, label: string) {
        try {
            await navigator.clipboard.writeText(value);
            toast.success(`${label} copied`);
        } catch {
            toast.error('Could not copy — select the text and copy it manually.');
        }
    }

    const timeline = auditLog.slice(0, TIMELINE_LIMIT);

    return (
        <PlatformLayout
            breadcrumbs={[
                { label: 'Organizations', href: '/organizations' },
                { label: organization.name },
            ]}
        >
            <Head title={organization.name} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Organization profile</div>
                    <div className="page-subtitle">
                        Account, workspace access, consultants and recorded activity for this
                        client.
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="toolbar-btn" href="/organizations">
                        <ArrowLeft aria-hidden /> All organizations
                    </Link>
                    {provisioned ? (
                        <a
                            className="btn-add"
                            href={`${base}/visit`}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <ExternalLink aria-hidden /> Visit workspace
                        </a>
                    ) : (
                        <button type="button" className="btn-add" disabled>
                            <ExternalLink aria-hidden /> Visit workspace
                        </button>
                    )}
                </div>
            </div>

            {!provisioned && (
                <div className="note warn" style={{ marginBottom: 16 }}>
                    <Clock aria-hidden />
                    <div>
                        <b>Setting up the workspace.</b> This organization’s database is being
                        provisioned in the background. The page refreshes itself — sign-in and admin
                        setup unlock once it is ready.
                    </div>
                </div>
            )}

            {organization.status === 'suspended' && (
                <div className="note warn" style={{ marginBottom: 16 }}>
                    <CirclePause aria-hidden />
                    <div>
                        <b>Account suspended.</b>{' '}
                        {organization.suspendedReason ?? 'No reason recorded.'}
                        {organization.suspendedAt !== null && (
                            <>
                                {' · '}
                                <span className="mono">{formatDate(organization.suspendedAt)}</span>
                            </>
                        )}
                    </div>
                </div>
            )}

            {/* Identity — who this client is, in one line. */}
            <div className="card">
                <div className="card-body">
                    <div
                        style={{ display: 'flex', alignItems: 'center', gap: 14, flexWrap: 'wrap' }}
                    >
                        <OrgLogoUpload
                            slug={organization.slug}
                            name={organization.name}
                            status={organization.status}
                            canEdit={canManage}
                        />
                        <div style={{ flex: 1, minWidth: 200 }}>
                            <div className="flex flex-wrap items-center gap-2.5">
                                <div style={{ fontSize: 19, fontWeight: 800, color: 'var(--ink)' }}>
                                    {organization.name}
                                </div>
                                <OrgStatusBadge status={organization.status} />
                                {metrics.hasMetrics && (
                                    <span className="tag">
                                        {metrics.setupCompleted ? 'Setup complete' : 'In setup'}
                                    </span>
                                )}
                            </div>
                            <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                                <span className="cell-email">{workspaceHost}</span>
                                {organization.primaryStandard !== null && (
                                    <span className="cell-email">
                                        {organization.primaryStandard}
                                    </span>
                                )}
                                <span className="cell-email">
                                    Onboarded {formatDate(organization.createdAt)}
                                </span>
                                {metrics.lastActivityAt !== null && (
                                    <span className="cell-email">
                                        Last active {formatDate(metrics.lastActivityAt)}
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="USERS"
                    value={organization.usersCount}
                    sub="People in this workspace"
                    icon={Users}
                    tone="primary"
                />
                <KpiCard
                    label="DASHBOARDS"
                    value={organization.dashboardsCount}
                    sub="Boards the client has built"
                    icon={LayoutDashboard}
                    tone="info"
                />
                <KpiCard
                    label="OPEN FINDINGS"
                    value={metrics.findingsOpen}
                    sub="Awaiting a corrective action"
                    icon={CircleAlert}
                    tone="primary"
                    modifier={metrics.findingsOpen > 0 ? 'urgent' : undefined}
                />
                <KpiCard
                    label="OVERDUE"
                    value={metrics.findingsOverdue}
                    sub="Past the agreed due date"
                    icon={TriangleAlert}
                    tone="warn"
                    modifier={metrics.findingsOverdue > 0 ? 'urgent' : undefined}
                />
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="CLOSED"
                    value={metrics.findingsClosed}
                    sub="Verified and closed out"
                    icon={CircleCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="CLOSURE RATE"
                    value={metrics.closureRate}
                    percent
                    sub="Share of this client’s findings closed"
                    icon={TrendingUp}
                    tone="success"
                />
                <KpiCard
                    label="CONSULTANTS"
                    value={assigned.length}
                    sub="QMS staff advising this client"
                    icon={Users}
                    tone="info"
                />
                <KpiCard
                    label="SYSTEMS"
                    value={organization.standardsInUse.length}
                    sub="Management systems activated"
                    icon={ShieldCheck}
                    tone="primary"
                />
            </div>

            <div className="field-hint" style={{ marginTop: -6, marginBottom: 18 }}>
                {metrics.hasMetrics && metrics.refreshedAt !== null
                    ? `Rollups updated ${formatDateTime(metrics.refreshedAt)} — they refresh hourly.`
                    : 'Rollups are gathered hourly — figures appear once the first run completes.'}
            </div>

            <div className="grid-2">
                <div className="stack">
                    {/* Workspace access */}
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Globe />
                                    </span>
                                    Workspace access
                                </div>
                                <div className="subtitle">
                                    Users sign in at this organization’s own subdomain, each with
                                    their own email and password
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            {provisioned ? (
                                <>
                                    <div className="copy-field">
                                        <input
                                            value={loginUrl}
                                            readOnly
                                            aria-label="Workspace sign-in link"
                                        />
                                        <button
                                            type="button"
                                            className="toolbar-btn"
                                            onClick={() => copy(loginUrl, 'Sign-in link')}
                                        >
                                            <Copy aria-hidden /> Copy
                                        </button>
                                        <a
                                            className="toolbar-btn"
                                            href={loginUrl}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <ExternalLink aria-hidden /> Open
                                        </a>
                                    </div>
                                    {!hasAdmin && (
                                        <div className="field-hint" style={{ marginTop: 10 }}>
                                            No users yet — use <b>Create the first admin</b> to
                                            generate sign-in credentials.
                                        </div>
                                    )}
                                </>
                            ) : (
                                <div className="note info">
                                    <Info aria-hidden />
                                    <div>
                                        The sign-in link appears once the workspace finishes
                                        provisioning.
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Management systems */}
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ShieldCheck />
                                    </span>
                                    Management systems in use
                                </div>
                                <div className="subtitle">
                                    The ISO systems this client has activated inside its workspace
                                </div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            {organization.standardsInUse.length === 0 ? (
                                <div className="note info" style={{ marginTop: 12 }}>
                                    <Info aria-hidden />
                                    <div>
                                        {organization.primaryStandard === null
                                            ? 'No management system yet — choosing one is the first step of setup.'
                                            : `${organization.primaryStandard} was chosen at onboarding but has not been activated in the workspace yet.`}
                                    </div>
                                </div>
                            ) : (
                                organization.standardsInUse.map((standard) => (
                                    <div className="list-row" key={standard}>
                                        <div className="sq-ic primary" aria-hidden>
                                            <ShieldCheck />
                                        </div>
                                        <div className="lr-main">
                                            <div className="lr-title">{standard}</div>
                                            <div className="lr-sub">
                                                {standard === organization.primaryStandard
                                                    ? 'Primary management system'
                                                    : 'Activated in the workspace'}
                                            </div>
                                        </div>
                                        <span className="status-pill st-active">
                                            <span className="dot" aria-hidden />
                                            Active
                                        </span>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    {/* Consultants */}
                    {canManage && (
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <Users />
                                        </span>
                                        Assigned consultants
                                    </div>
                                    <div className="subtitle">
                                        Read-only access: they review findings and leave guidance,
                                        and never edit this client’s data
                                    </div>
                                </div>
                            </div>
                            <div className="card-body" style={{ paddingTop: 6 }}>
                                {assigned.length === 0 ? (
                                    <div className="note info" style={{ marginTop: 12 }}>
                                        <Info aria-hidden />
                                        <div>No consultant is advising this client yet.</div>
                                    </div>
                                ) : (
                                    assigned.map((consultant) => (
                                        <div className="list-row" key={consultant.id}>
                                            <div
                                                className="cell-avatar"
                                                style={{ background: 'var(--accent)' }}
                                                aria-hidden
                                            >
                                                {initials(consultant.name)}
                                            </div>
                                            <div className="lr-main">
                                                <div className="lr-title">
                                                    {consultant.name}
                                                    {!consultant.isActive && (
                                                        <span
                                                            style={{
                                                                color: 'var(--muted)',
                                                                fontWeight: 500,
                                                            }}
                                                        >
                                                            {' '}
                                                            (inactive)
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="lr-sub ltr">{consultant.email}</div>
                                            </div>
                                            <button
                                                type="button"
                                                className="row-menu-btn is-active"
                                                aria-label={`Unassign ${consultant.name}`}
                                                onClick={() => unassignConsultant(consultant.id)}
                                            >
                                                <X aria-hidden />
                                            </button>
                                        </div>
                                    ))
                                )}

                                {unassigned.length > 0 && (
                                    <>
                                        <div className="divider" />
                                        <form
                                            onSubmit={assignConsultant}
                                            className="flex items-end gap-2"
                                        >
                                            <div className="form-field" style={{ flex: 1 }}>
                                                <label htmlFor="assign-consultant">
                                                    Assign a consultant
                                                </label>
                                                <select
                                                    id="assign-consultant"
                                                    className="form-select"
                                                    value={assignForm.data.consultant_id}
                                                    onChange={(e) =>
                                                        assignForm.setData(
                                                            'consultant_id',
                                                            e.target.value
                                                                ? Number(e.target.value)
                                                                : '',
                                                        )
                                                    }
                                                >
                                                    <option value="">Select…</option>
                                                    {unassigned.map((consultant) => (
                                                        <option
                                                            key={consultant.id}
                                                            value={consultant.id}
                                                        >
                                                            {consultant.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <button
                                                type="submit"
                                                className="btn-secondary"
                                                disabled={
                                                    assignForm.processing ||
                                                    assignForm.data.consultant_id === ''
                                                }
                                            >
                                                <UserPlus aria-hidden /> Assign
                                            </button>
                                        </form>
                                    </>
                                )}
                            </div>
                        </div>
                    )}

                    {/* Activity history */}
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ScrollText />
                                    </span>
                                    Activity history
                                </div>
                                <div className="subtitle">
                                    {auditLog.length === 0
                                        ? 'Visits and state changes are recorded here'
                                        : `The ${timeline.length} most recent actions recorded on this account`}
                                </div>
                            </div>
                            <Link className="toolbar-btn" href="/audit-log">
                                Full audit log
                            </Link>
                        </div>
                        <div className="card-body">
                            {timeline.length === 0 ? (
                                <EmptyPanel
                                    inset
                                    icon={ScrollText}
                                    title="No recorded actions"
                                    description="Onboarding, sign-in resets, consultant changes and dashboard visits all appear here."
                                />
                            ) : (
                                <div className="timeline">
                                    {timeline.map((log) => {
                                        const detail = auditDetail(log.properties);

                                        return (
                                            <div
                                                className={`tl-item${AUDIT_TONE[log.action] ?? ''}`}
                                                key={log.id}
                                            >
                                                <div className="tl-t">
                                                    {ACTION_LABEL[log.action] ?? log.action}
                                                </div>
                                                <div className="tl-d">
                                                    {log.actor ?? 'System'}
                                                    {detail !== null && ` — ${detail}`}
                                                </div>
                                                <div className="tl-m">
                                                    {formatDateTime(log.createdAt)}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                <div className="stack">
                    {/* Account management */}
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Settings2 />
                                    </span>
                                    Manage account
                                </div>
                                <div className="subtitle">
                                    Actions that affect the whole organization’s access
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            {canManage ? (
                                <>
                                    {organization.status === 'active' && (
                                        <>
                                            <div className="form-field">
                                                <label htmlFor="reason">
                                                    Suspension reason (optional)
                                                </label>
                                                <textarea
                                                    id="reason"
                                                    className="form-textarea"
                                                    rows={2}
                                                    placeholder="e.g. Annual subscription lapsed"
                                                    value={reason}
                                                    onChange={(e) => setReason(e.target.value)}
                                                />
                                                <div className="field-hint">
                                                    Recorded in the audit log and shown on this
                                                    profile while the account stays suspended.
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                className="btn-secondary"
                                                style={{
                                                    width: '100%',
                                                    justifyContent: 'center',
                                                    marginTop: 12,
                                                }}
                                                onClick={() => post('/suspend')}
                                            >
                                                <CirclePause aria-hidden /> Suspend account
                                            </button>
                                        </>
                                    )}

                                    {organization.status !== 'active' && (
                                        <button
                                            type="button"
                                            className="btn-add"
                                            style={{ width: '100%', justifyContent: 'center' }}
                                            onClick={() => post('/activate')}
                                        >
                                            <CircleCheck aria-hidden /> Reactivate account
                                        </button>
                                    )}

                                    {organization.status !== 'archived' && (
                                        <button
                                            type="button"
                                            className="btn-secondary"
                                            style={{
                                                width: '100%',
                                                justifyContent: 'center',
                                                marginTop: 8,
                                            }}
                                            onClick={() =>
                                                post('/archive', `Archive ${organization.name}?`)
                                            }
                                        >
                                            <Archive aria-hidden /> Archive account
                                        </button>
                                    )}

                                    <div className="divider" />

                                    {!provisioned ? (
                                        <div className="field-hint">
                                            Admin setup unlocks once the workspace finishes
                                            provisioning.
                                        </div>
                                    ) : hasAdmin ? (
                                        <>
                                            <button
                                                type="button"
                                                className="btn-secondary"
                                                style={{ width: '100%', justifyContent: 'center' }}
                                                onClick={() =>
                                                    post(
                                                        '/reset-admin-password',
                                                        `Reset the admin password for ${organization.name}?`,
                                                    )
                                                }
                                            >
                                                <KeyRound aria-hidden /> Reset admin password
                                            </button>
                                            <div className="field-hint" style={{ marginTop: 8 }}>
                                                A new password is generated and shown once; the old
                                                one stops working immediately.
                                            </div>
                                        </>
                                    ) : (
                                        <form onSubmit={createAdmin}>
                                            <div className="form-field">
                                                <label htmlFor="admin-name">
                                                    Create the first admin
                                                </label>
                                                <input
                                                    id="admin-name"
                                                    className={`form-input${adminForm.errors.name ? ' error' : ''}`}
                                                    placeholder="Full name"
                                                    value={adminForm.data.name}
                                                    onChange={(e) =>
                                                        adminForm.setData('name', e.target.value)
                                                    }
                                                    aria-invalid={Boolean(adminForm.errors.name)}
                                                />
                                                {adminForm.errors.name && (
                                                    <div className="field-error">
                                                        {adminForm.errors.name}
                                                    </div>
                                                )}
                                            </div>
                                            <div className="form-field" style={{ marginTop: 10 }}>
                                                <label htmlFor="admin-email">Email</label>
                                                <input
                                                    id="admin-email"
                                                    type="email"
                                                    className={`form-input${adminForm.errors.email ? ' error' : ''}`}
                                                    placeholder="admin@example.com"
                                                    value={adminForm.data.email}
                                                    onChange={(e) =>
                                                        adminForm.setData('email', e.target.value)
                                                    }
                                                    aria-invalid={Boolean(adminForm.errors.email)}
                                                />
                                                {adminForm.errors.email && (
                                                    <div className="field-error">
                                                        {adminForm.errors.email}
                                                    </div>
                                                )}
                                            </div>
                                            <button
                                                type="submit"
                                                className="btn-secondary"
                                                style={{
                                                    width: '100%',
                                                    justifyContent: 'center',
                                                    marginTop: 12,
                                                }}
                                                disabled={adminForm.processing}
                                            >
                                                <UserPlus aria-hidden /> Create admin
                                            </button>
                                        </form>
                                    )}
                                </>
                            ) : (
                                <div className="note info">
                                    <Info aria-hidden />
                                    <div>
                                        You have read-only access to this organization. Account
                                        actions are reserved for super admins.
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* The one-time credential, shown after a reset or a first-admin creation. */}
                    {temp && (
                        <div className="card fade-up">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <KeyRound />
                                        </span>
                                        Temporary password
                                    </div>
                                    <div className="subtitle">
                                        Hand it to <span className="ltr">{temp.email}</span> now —
                                        it is shown once
                                    </div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="copy-field">
                                    <input
                                        value={temp.password}
                                        readOnly
                                        aria-label="Temporary password"
                                    />
                                    <button
                                        type="button"
                                        className="toolbar-btn"
                                        onClick={() => copy(temp.password, 'Password')}
                                    >
                                        <Copy aria-hidden /> Copy
                                    </button>
                                </div>
                                <a
                                    className="toolbar-btn"
                                    style={{ marginTop: 12 }}
                                    href={loginUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <LogIn aria-hidden /> Open the workspace sign-in page
                                </a>
                                <div className="note ok" style={{ marginTop: 12 }}>
                                    <CircleCheck aria-hidden />
                                    <div>
                                        This reset is recorded in the audit log under your name.
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* Account details */}
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Info />
                                    </span>
                                    Account details
                                </div>
                                <div className="subtitle">
                                    Fixed facts, set when the organization was onboarded
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="info-grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
                                <div className="info-item">
                                    <div className="il">SUBDOMAIN</div>
                                    <div className="iv mono">{organization.slug}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">ONBOARDED</div>
                                    <div className="iv mono">
                                        {formatDate(organization.createdAt)}
                                    </div>
                                </div>
                                <div className="info-item">
                                    <div className="il">STATUS</div>
                                    <div className="iv">
                                        {ORG_STATUS[organization.status].label}
                                    </div>
                                </div>
                                <div className="info-item">
                                    <div className="il">LAST ACTIVITY</div>
                                    <div className="iv mono">
                                        {formatDate(metrics.lastActivityAt)}
                                    </div>
                                </div>
                                <div className="info-item" style={{ gridColumn: '1 / -1' }}>
                                    <div className="il">TENANT ID</div>
                                    <div className="iv mono" style={{ wordBreak: 'break-all' }}>
                                        {organization.id}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </PlatformLayout>
    );
}
