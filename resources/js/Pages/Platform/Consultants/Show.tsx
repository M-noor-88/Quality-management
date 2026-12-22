import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Building2,
    CalendarDays,
    CircleAlert,
    CircleCheck,
    Info,
    Link2,
    Mail,
    Pencil,
    Power,
    ScrollText,
    TriangleAlert,
    Users,
} from 'lucide-react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';
import { useConfirm } from '@/Components/ui/confirm';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate, formatDateTime } from '@/lib/dates';
import { initials } from '@/lib/initials';
import { ACTION_LABEL } from '@/lib/platform';
import type { ConsultantAuditItem, ConsultantClientRow, ConsultantDetail } from '@/types';

interface ShowProps {
    consultant: ConsultantDetail;
    clients: ConsultantClientRow[];
    auditLog: ConsultantAuditItem[];
}

/** How recent each audited action reads on the timeline. */
const AUDIT_TONE: Record<string, string> = {
    created_tenant: ' ok',
    created_admin: ' ok',
    activated_tenant: ' ok',
    suspended_tenant: ' warn',
    archived_tenant: ' warn',
    reset_password: ' warn',
    unassigned_consultant: ' warn',
};

/* The account-state dot now lives in `OrgAvatar`, the one component every surface that
   draws a client's mark goes through. */

/** How many events the profile shows before deferring to the portfolio audit log. */
const TIMELINE_LIMIT = 10;

/**
 * One consultant's profile (archetype C). No mockup covers this page — it takes its shape from
 * `designs/05_console_org_profile.html`, which answers the same question about an organization.
 *
 * Every figure here is a **central** read: the assignment pivot, the hourly `platform_metrics`
 * rollup and the audit table. Opening a consultant with twenty clients costs one page of queries,
 * not twenty schema switches.
 */
export default function Show({ consultant, clients, auditLog }: ShowProps) {
    const confirm = useConfirm();

    const openFindings = clients.reduce((sum, client) => sum + client.openFindings, 0);
    const overdueFindings = clients.reduce((sum, client) => sum + client.overdueFindings, 0);
    const activeClients = clients.filter((client) => client.status === 'active').length;
    const timeline = auditLog.slice(0, TIMELINE_LIMIT);

    async function setActive() {
        if (consultant.isActive) {
            const ok = await confirm({
                title: `Deactivate ${consultant.name}?`,
                description:
                    'They lose access to the Console immediately. Their client assignments, comments and recommendations are all kept.',
                confirmLabel: 'Deactivate',
                destructive: true,
            });
            if (!ok) return;
        }
        router.patch(
            `/consultants/${consultant.id}/active`,
            { active: !consultant.isActive },
            { preserveScroll: true },
        );
    }

    return (
        <PlatformLayout
            breadcrumbs={[
                { label: 'Consultants', href: '/consultants' },
                { label: consultant.name },
            ]}
        >
            <Head title={consultant.name} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Consultant profile</div>
                    <div className="page-subtitle">
                        Who they are, the clients they carry, and what they have done in the Console.
                    </div>
                </div>
                <div className="page-actions">
                    <Link className="toolbar-btn" href="/consultants">
                        <ArrowLeft aria-hidden /> All consultants
                    </Link>
                    <Link className="btn-add" href={`/consultants/${consultant.id}/edit`}>
                        <Pencil aria-hidden /> Edit details
                    </Link>
                </div>
            </div>

            {!consultant.isActive && (
                <div className="note warn" style={{ marginBottom: 16 }}>
                    <Power aria-hidden />
                    <div>
                        <b>This account is deactivated.</b> They cannot sign in to the Console. Their
                        client assignments and everything they authored are untouched, and reactivating
                        restores access immediately.
                    </div>
                </div>
            )}

            {/* Identity */}
            <div className="card">
                <div className="card-body">
                    <div style={{ display: 'flex', alignItems: 'center', gap: 14, flexWrap: 'wrap' }}>
                        <div
                            className={`cell-avatar${consultant.isActive ? '' : ' offline'}`}
                            style={{ width: 52, height: 52, fontSize: 17, background: 'var(--accent)' }}
                            aria-hidden
                        >
                            {initials(consultant.name)}
                        </div>
                        <div style={{ flex: 1, minWidth: 200 }}>
                            <div className="flex flex-wrap items-center gap-2.5">
                                <div style={{ fontSize: 19, fontWeight: 800, color: 'var(--ink)' }}>
                                    {consultant.name}
                                </div>
                                <span
                                    className={`status-pill ${consultant.isActive ? 'st-active' : 'st-inactive'}`}
                                >
                                    <span className="dot" aria-hidden />
                                    {consultant.isActive ? 'Active' : 'Inactive'}
                                </span>
                                <span className="tag">Consultant</span>
                            </div>
                            <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                                <span className="cell-email">{consultant.email}</span>
                                <span className="cell-email">
                                    Joined {formatDate(consultant.createdAt)}
                                </span>
                            </div>
                        </div>
                        <button
                            type="button"
                            className={consultant.isActive ? 'btn-secondary' : 'btn-add'}
                            onClick={setActive}
                        >
                            <Power aria-hidden />
                            {consultant.isActive ? 'Deactivate' : 'Reactivate'}
                        </button>
                    </div>
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="CLIENTS"
                    value={clients.length}
                    sub="Organizations assigned to them"
                    icon={Building2}
                    tone="primary"
                />
                <KpiCard
                    label="ACTIVE CLIENTS"
                    value={activeClients}
                    sub="Workspaces running now"
                    icon={CircleCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="OPEN FINDINGS"
                    value={openFindings}
                    sub="Across their whole portfolio"
                    icon={CircleAlert}
                    tone="warn"
                    modifier={openFindings > 0 ? 'urgent' : undefined}
                />
                <KpiCard
                    label="OVERDUE"
                    value={overdueFindings}
                    sub="Past the agreed due date"
                    icon={TriangleAlert}
                    tone="warn"
                    modifier={overdueFindings > 0 ? 'urgent' : undefined}
                />
            </div>

            <div className="grid-2">
                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Link2 />
                                    </span>
                                    Assigned clients
                                </div>
                                <div className="subtitle">
                                    {clients.length === 0
                                        ? 'Assignment is made on each organization’s own profile'
                                        : `${clients.length} ${clients.length === 1 ? 'organization' : 'organizations'} — assignment is made on each organization’s own profile`}
                                </div>
                            </div>
                        </div>
                        <div className="card-body" style={{ padding: 0 }}>
                            {clients.length === 0 ? (
                                <div style={{ padding: 22 }}>
                                    <EmptyPanel
                                        inset
                                        icon={Building2}
                                        title="No clients assigned"
                                        description="Open an organization’s profile and assign this consultant there. Until then they see an empty Consultation page."
                                        action={
                                            <Link className="btn-add" href="/organizations">
                                                Go to organizations
                                            </Link>
                                        }
                                    />
                                </div>
                            ) : (
                                <div className="table-scroll">
                                    <table className="data-table">
                                        <thead>
                                            <tr>
                                                <th>Organization</th>
                                                <th style={{ width: 120 }}>Status</th>
                                                <th style={{ width: 80 }}>Open</th>
                                                <th style={{ width: 80 }}>Users</th>
                                                <th style={{ width: 120 }}>Last active</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {clients.map((client) => (
                                                <tr key={client.id}>
                                                    <td>
                                                        <div className="cell-person">
                                                            <OrgAvatar
                                                                name={client.name}
                                                                status={client.status}
                                                                slug={client.slug}
                                                            />
                                                            <div className="min-w-0">
                                                                <Link
                                                                    className="cell-name"
                                                                    href={`/organizations/${client.slug}`}
                                                                >
                                                                    {client.name}
                                                                </Link>
                                                                <div className="cell-role">
                                                                    {client.primaryStandard ??
                                                                        'No management system'}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <OrgStatusBadge status={client.status} />
                                                    </td>
                                                    <td>
                                                        <span
                                                            className="num"
                                                            style={
                                                                client.overdueFindings > 0
                                                                    ? {
                                                                          color: 'var(--danger-ink)',
                                                                          fontWeight: 700,
                                                                      }
                                                                    : undefined
                                                            }
                                                        >
                                                            {client.openFindings}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span className="num">{client.usersCount}</span>
                                                    </td>
                                                    <td>
                                                        <span className="mono" style={{ fontSize: 12 }}>
                                                            {formatDate(client.lastActivityAt)}
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ScrollText />
                                    </span>
                                    Console activity
                                </div>
                                <div className="subtitle">
                                    {timeline.length === 0
                                        ? 'Nothing recorded against this account yet'
                                        : `The ${timeline.length} most recent actions they took`}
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
                                    title="No recorded activity"
                                    description="Opening a client’s workspace and other Console actions are recorded here."
                                />
                            ) : (
                                <div className="timeline">
                                    {timeline.map((entry) => (
                                        <div
                                            className={`tl-item${AUDIT_TONE[entry.action] ?? ''}`}
                                            key={entry.id}
                                        >
                                            <div className="tl-t">
                                                {ACTION_LABEL[entry.action] ?? entry.action}
                                            </div>
                                            <div className="tl-d">{entry.tenant ?? 'No organization'}</div>
                                            <div className="tl-m">{formatDateTime(entry.createdAt)}</div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Info />
                                    </span>
                                    Account details
                                </div>
                                <div className="subtitle">Set when the account was created</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="info-grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
                                <div className="info-item">
                                    <div className="il">ROLE</div>
                                    <div className="iv">Consultant</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">JOINED</div>
                                    <div className="iv mono">{formatDate(consultant.createdAt)}</div>
                                </div>
                                <div className="info-item" style={{ gridColumn: '1 / -1' }}>
                                    <div className="il">EMAIL</div>
                                    <div className="iv mono" style={{ wordBreak: 'break-all' }}>
                                        {consultant.email}
                                    </div>
                                </div>
                            </div>

                            <div className="divider" />

                            <Link
                                className="btn-secondary"
                                href={`/consultants/${consultant.id}/edit`}
                                style={{ width: '100%', justifyContent: 'center' }}
                            >
                                <Pencil aria-hidden /> Edit name and email
                            </Link>
                            <div className="field-hint" style={{ marginTop: 8 }}>
                                Role and password cannot be edited. A forgotten password is replaced by
                                creating a new one-time credential.
                            </div>
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Users />
                                    </span>
                                    Reach
                                </div>
                                <div className="subtitle">What this consultant can see today</div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            <div className="list-row">
                                <div className="sq-ic primary" aria-hidden>
                                    <Building2 />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">
                                        {clients.length} assigned{' '}
                                        {clients.length === 1 ? 'organization' : 'organizations'}
                                    </div>
                                    <div className="lr-sub">
                                        {clients.length === 0
                                            ? 'They currently see nothing'
                                            : clients
                                                  .slice(0, 3)
                                                  .map((client) => client.name)
                                                  .join(', ') +
                                              (clients.length > 3 ? ` +${clients.length - 3} more` : '')}
                                    </div>
                                </div>
                            </div>
                            <div className="list-row">
                                <div className="sq-ic info" aria-hidden>
                                    <Mail />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">Signs in at this Console</div>
                                    <div className="lr-sub">
                                        Never on a client subdomain — the Console enters each schema on
                                        their behalf, and records that it did
                                    </div>
                                </div>
                            </div>
                            <div className="list-row">
                                <div className="sq-ic ok" aria-hidden>
                                    <CalendarDays />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">
                                        Figures refresh hourly
                                    </div>
                                    <div className="lr-sub">
                                        Open and overdue counts come from the portfolio rollup, not a
                                        live read of each client
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {clients.length > 0 && (
                        <div className="note info">
                            <Info aria-hidden />
                            <div>
                                To add or remove a client, open that organization’s profile — assignment
                                lives with the organization, and both sides of the change are audited.{' '}
                                <Link href="/organizations">Go to organizations</Link>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </PlatformLayout>
    );
}
