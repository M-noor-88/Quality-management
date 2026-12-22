import { Head, Link } from '@inertiajs/react';
import { Building2, CircleAlert, MessagesSquare, Search, SearchX, Users } from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { ORG_STATUS } from '@/Components/platform/OrgStatusBadge';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import type { ConsultationClient, OrgStatus } from '@/types';

interface IndexProps {
    clients: ConsultationClient[];
}

type StatusFilter = 'all' | OrgStatus;

const FILTERS: { value: StatusFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'active', label: ORG_STATUS.active.label },
    { value: 'suspended', label: ORG_STATUS.suspended.label },
    { value: 'archived', label: ORG_STATUS.archived.label },
];

/* The account-state dot now lives in `OrgAvatar`, which every surface that draws a
   client's mark goes through — the mapping was duplicated across four files. */

/**
 * The consultant's Consultation home — `designs/06_console_consultation.html`.
 *
 * A card grid rather than a table, because the unit of work here is a *client*, not a row: the
 * consultant picks one and enters its read-only workspace. Consultants never sign in to a tenant
 * subdomain; the Console enters the schema for them, server-side and audited.
 */
export default function Index({ clients }: IndexProps) {
    const [query, setQuery] = useState('');
    const [status, setStatus] = useState<StatusFilter>('all');

    const totals = useMemo(
        () => ({
            openFindings: clients.reduce((sum, client) => sum + client.openFindings, 0),
            needReview: clients.filter((client) => client.openFindings > 0).length,
            users: clients.reduce((sum, client) => sum + client.usersCount, 0),
        }),
        [clients],
    );

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        return clients.filter((client) => {
            if (status !== 'all' && client.status !== status) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return (
                client.name.toLowerCase().includes(term) ||
                client.slug.toLowerCase().includes(term) ||
                (client.primaryStandard ?? '').toLowerCase().includes(term)
            );
        });
    }, [clients, query, status]);

    return (
        <PlatformLayout
            breadcrumbs={[{ label: 'Consultation' }]}
            search={{ placeholder: 'Search your clients…', value: query, onChange: setQuery }}
        >
            <Head title="Consultation" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Consultation</div>
                    <div className="page-subtitle">
                        The client organizations assigned to you. Open one to review its findings
                        and leave a written recommendation.
                    </div>
                </div>
            </div>

            {clients.length > 0 && (
                <div className="kpi-grid">
                    <KpiCard
                        label="ASSIGNED"
                        value={clients.length}
                        sub="Clients in your portfolio"
                        icon={MessagesSquare}
                        tone="primary"
                    />
                    <KpiCard
                        label="OPEN FINDINGS"
                        value={totals.openFindings}
                        sub="Across every client you advise"
                        icon={CircleAlert}
                        tone="warn"
                        modifier={totals.openFindings > 0 ? 'urgent' : undefined}
                    />
                    <KpiCard
                        label="NEEDS REVIEW"
                        value={totals.needReview}
                        sub="Clients carrying at least one open finding"
                        icon={Building2}
                        tone="info"
                    />
                    <KpiCard
                        label="USERS"
                        value={totals.users}
                        sub="People across your portfolio"
                        icon={Users}
                        tone="success"
                    />
                </div>
            )}

            {clients.length > 0 && (
                <div className="filter-toolbar">
                    <div className="search-box">
                        <Search aria-hidden />
                        <input
                            type="search"
                            value={query}
                            placeholder="Search by name, subdomain or system…"
                            aria-label="Search clients"
                            onChange={(event) => setQuery(event.target.value)}
                        />
                    </div>
                    <div className="chip-row" role="group" aria-label="Account status">
                        {FILTERS.map((filter) => (
                            <button
                                key={filter.value}
                                type="button"
                                className={`chip${status === filter.value ? ' active' : ''}`}
                                aria-pressed={status === filter.value}
                                onClick={() => setStatus(filter.value)}
                            >
                                {filter.label}
                            </button>
                        ))}
                    </div>
                </div>
            )}

            {clients.length === 0 ? (
                <EmptyPanel
                    icon={Building2}
                    title="No clients assigned to you"
                    description="A super admin assigns you to an organization from its profile in Organizations. Assigned clients appear here within a minute."
                />
            ) : rows.length === 0 ? (
                <EmptyPanel
                    icon={SearchX}
                    title="No client matches this filter"
                    description="Try another name, or set the status filter back to All to see your whole portfolio."
                    action={
                        <button
                            type="button"
                            className="btn-add"
                            onClick={() => {
                                setQuery('');
                                setStatus('all');
                            }}
                        >
                            Clear filters
                        </button>
                    }
                />
            ) : (
                <div className="grid-3">
                    {rows.map((client) => (
                        <Link
                            className="org-card"
                            href={`/consultation/${client.slug}`}
                            key={client.id}
                        >
                            <div className="oc-head">
                                <OrgAvatar
                                    name={client.name}
                                    status={client.status}
                                    slug={client.slug}
                                />
                                <div className="min-w-0 flex-1">
                                    <div className="oc-name">{client.name}</div>
                                    <div className="oc-sub">
                                        {client.primaryStandard ?? 'No management system chosen'}
                                    </div>
                                </div>
                                <span className={`status-pill ${ORG_STATUS[client.status].pill}`}>
                                    <span className="dot" aria-hidden />
                                    {ORG_STATUS[client.status].label}
                                </span>
                            </div>
                            <div className="oc-foot">
                                <span className="oc-stat">
                                    <CircleAlert aria-hidden />
                                    {client.openFindings} open
                                </span>
                                <span className="oc-stat">
                                    <Users aria-hidden />
                                    {client.usersCount} users
                                </span>
                            </div>
                        </Link>
                    ))}
                </div>
            )}
        </PlatformLayout>
    );
}
