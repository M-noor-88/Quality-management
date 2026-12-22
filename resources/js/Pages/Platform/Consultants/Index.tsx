import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Building2,
    CircleCheck,
    CircleSlash,
    Eye,
    KeyRound,
    Link2,
    Lock,
    MessagesSquare,
    Power,
    Search,
    SearchX,
    ShieldCheck,
    UserPlus,
    Users,
} from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { TableShell } from '@/Components/data/TableShell';
import { useConfirm } from '@/Components/ui/confirm';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { ConsultantRow, SharedProps } from '@/types';

interface IndexProps {
    consultants: ConsultantRow[];
}

type StatusFilter = 'all' | 'active' | 'inactive';

const FILTERS: { value: StatusFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'active', label: 'Active' },
    { value: 'inactive', label: 'Inactive' },
];

/** What the consultant role can and cannot do. Fixed for every consultant — not per-person. */
const CAPABILITIES = [
    {
        allowed: true,
        icon: Eye,
        title: 'Read an assigned client’s data',
        text: 'Findings, activities, entered records, KPIs and dashboards',
    },
    {
        allowed: true,
        icon: MessagesSquare,
        title: 'Leave written guidance',
        text: 'A comment on a finding, or an org-level recommendation against a management system',
    },
    {
        allowed: false,
        icon: Lock,
        title: 'Never edits client data',
        text: 'No data entry, and no change to the structure of a quality system',
    },
    {
        allowed: false,
        icon: CircleSlash,
        title: 'Never reaches an unassigned client',
        text: 'Assignment happens on each organization’s profile, and the server re-checks it every request',
    },
] as const;

/**
 * The consultant roster — `designs/08_console_consultants.html` (archetype B), super-admin only.
 *
 * Creating a consultant issues a one-time temporary password to relay by hand (Phase 1 sends no
 * mail). Deactivating blocks sign-in but keeps the account and everything they authored, so the
 * name on an old recommendation stays correct. There is no delete, by design.
 */
export default function Index({ consultants }: IndexProps) {
    const temp = usePage<SharedProps>().props.flash.temporaryPassword;
    const confirm = useConfirm();
    const form = useForm({ name: '', email: '' });

    const [query, setQuery] = useState('');
    const [status, setStatus] = useState<StatusFilter>('all');

    function create(e: FormEvent) {
        e.preventDefault();
        form.post('/consultants', { preserveScroll: true, onSuccess: () => form.reset() });
    }

    async function setActive(consultant: ConsultantRow) {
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

    const totals = useMemo(
        () => ({
            active: consultants.filter((one) => one.isActive).length,
            assignments: consultants.reduce((sum, one) => sum + one.assignedCount, 0),
            unassigned: consultants.filter((one) => one.isActive && one.assignedCount === 0).length,
        }),
        [consultants],
    );

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        return consultants.filter((consultant) => {
            if (status !== 'all' && consultant.isActive !== (status === 'active')) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return (
                consultant.name.toLowerCase().includes(term) ||
                consultant.email.toLowerCase().includes(term)
            );
        });
    }, [consultants, query, status]);

    return (
        <PlatformLayout
            breadcrumbs={[{ label: 'Consultants' }]}
            search={{ placeholder: 'Search consultants…', value: query, onChange: setQuery }}
        >
            <Head title="Consultants" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Consultants</div>
                    <div className="page-subtitle">
                        The QMS staff who review client data and leave recommendations. Each one
                        sees only the organizations assigned to them.
                    </div>
                </div>
            </div>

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
                                Relay it to <span className="ltr">{temp.email}</span> now — it is
                                shown once, and they sign in at this Console
                            </div>
                        </div>
                    </div>
                    <div className="card-body">
                        <div className="copy-field">
                            <input value={temp.password} readOnly aria-label="Temporary password" />
                        </div>
                    </div>
                </div>
            )}

            <div className="kpi-grid">
                <KpiCard
                    label="CONSULTANTS"
                    value={consultants.length}
                    sub="On the roster"
                    icon={Users}
                    tone="primary"
                />
                <KpiCard
                    label="ACTIVE"
                    value={totals.active}
                    sub="Able to sign in right now"
                    icon={CircleCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="ASSIGNMENTS"
                    value={totals.assignments}
                    sub="Consultant-to-client links in place"
                    icon={Link2}
                    tone="info"
                />
                <KpiCard
                    label="UNASSIGNED"
                    value={totals.unassigned}
                    sub="Active consultants carrying no client"
                    icon={Building2}
                    tone="warn"
                    modifier={totals.unassigned > 0 ? 'urgent' : undefined}
                />
            </div>

            <div className="grid-2">
                <div>
                    <div className="filter-toolbar">
                        <div className="search-box">
                            <Search aria-hidden />
                            <input
                                type="search"
                                value={query}
                                placeholder="Search by name or email…"
                                aria-label="Search consultants"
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

                    <TableShell count={rows.length} noun="consultant">
                        {consultants.length === 0 ? (
                            <EmptyPanel
                                inset
                                icon={Users}
                                title="No consultants yet"
                                description="Add the first one with the form beside this table, then assign them to clients from each organization’s profile."
                            />
                        ) : rows.length === 0 ? (
                            <EmptyPanel
                                inset
                                icon={SearchX}
                                title="No consultant matches this filter"
                                description="Try another name or email, or set the status filter back to All."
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
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Consultant</th>
                                        <th style={{ width: 130 }}>Status</th>
                                        <th style={{ width: 90 }}>Clients</th>
                                        <th style={{ width: 120 }}>Joined</th>
                                        <th style={{ width: 44 }} />
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.map((consultant) => (
                                        <tr key={consultant.id}>
                                            <td>
                                                <div className="cell-person">
                                                    <div
                                                        className={`cell-avatar${consultant.isActive ? '' : ' offline'}`}
                                                        style={{ background: 'var(--accent)' }}
                                                        aria-hidden
                                                    >
                                                        {initials(consultant.name)}
                                                    </div>
                                                    <div className="min-w-0">
                                                        <Link
                                                            className="cell-name"
                                                            href={`/consultants/${consultant.id}`}
                                                        >
                                                            {consultant.name}
                                                        </Link>
                                                        <div className="cell-email">
                                                            {consultant.email}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span
                                                    className={`status-pill ${consultant.isActive ? 'st-active' : 'st-inactive'}`}
                                                >
                                                    <span className="dot" aria-hidden />
                                                    {consultant.isActive ? 'Active' : 'Inactive'}
                                                </span>
                                            </td>
                                            <td>
                                                <span className="num">
                                                    {consultant.assignedCount}
                                                </span>
                                            </td>
                                            <td>
                                                <span className="mono" style={{ fontSize: 12 }}>
                                                    {formatDate(consultant.createdAt)}
                                                </span>
                                            </td>
                                            <td>
                                                <button
                                                    type="button"
                                                    className="row-menu-btn"
                                                    title={
                                                        consultant.isActive
                                                            ? `Deactivate ${consultant.name}`
                                                            : `Reactivate ${consultant.name}`
                                                    }
                                                    aria-label={
                                                        consultant.isActive
                                                            ? `Deactivate ${consultant.name}`
                                                            : `Reactivate ${consultant.name}`
                                                    }
                                                    onClick={() => setActive(consultant)}
                                                >
                                                    <Power aria-hidden />
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </TableShell>
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <UserPlus />
                                    </span>
                                    Add a consultant
                                </div>
                                <div className="subtitle">
                                    A one-time password is generated and shown once — relay it
                                    yourself
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <form onSubmit={create} noValidate>
                                <div className="form-field">
                                    <label htmlFor="consultant_name">
                                        Full name <span className="req">*</span>
                                    </label>
                                    <input
                                        id="consultant_name"
                                        className={`form-input${form.errors.name ? ' error' : ''}`}
                                        placeholder="e.g. Noura Al-Shammari"
                                        value={form.data.name}
                                        onChange={(e) => form.setData('name', e.target.value)}
                                        aria-invalid={Boolean(form.errors.name)}
                                    />
                                    {form.errors.name ? (
                                        <div className="field-error">{form.errors.name}</div>
                                    ) : (
                                        <div className="field-hint">
                                            This name is stamped on every recommendation they write.
                                        </div>
                                    )}
                                </div>

                                <div className="form-field" style={{ marginTop: 14 }}>
                                    <label htmlFor="consultant_email">
                                        Email <span className="req">*</span>
                                    </label>
                                    <input
                                        id="consultant_email"
                                        type="email"
                                        className={`form-input${form.errors.email ? ' error' : ''}`}
                                        placeholder="name@company.com"
                                        value={form.data.email}
                                        onChange={(e) => form.setData('email', e.target.value)}
                                        aria-invalid={Boolean(form.errors.email)}
                                    />
                                    {form.errors.email && (
                                        <div className="field-error">{form.errors.email}</div>
                                    )}
                                </div>

                                <button
                                    type="submit"
                                    className="btn-add"
                                    style={{
                                        width: '100%',
                                        justifyContent: 'center',
                                        marginTop: 18,
                                    }}
                                    disabled={form.processing}
                                >
                                    <UserPlus aria-hidden />
                                    {form.processing ? 'Creating…' : 'Add consultant'}
                                </button>
                            </form>
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ShieldCheck />
                                    </span>
                                    What a consultant can do
                                </div>
                                <div className="subtitle">
                                    Fixed for the role — there are no per-person permissions
                                </div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            {CAPABILITIES.map((capability) => (
                                <div className="list-row" key={capability.title}>
                                    <div
                                        className={`sq-ic ${capability.allowed ? 'ok' : 'danger'}`}
                                        aria-hidden
                                    >
                                        <capability.icon />
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title">{capability.title}</div>
                                        <div className="lr-sub">{capability.text}</div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </PlatformLayout>
    );
}
