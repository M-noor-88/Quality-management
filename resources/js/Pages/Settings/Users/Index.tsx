import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    CircleCheck,
    Download,
    Pencil,
    Plus,
    SearchX,
    ShieldCheck,
    Trash2,
    UserCog,
    UserRoundCog,
    Users,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { FilterChipGroup, FilterPanel } from '@/Components/data/FilterPanel';
import { FilterToolbar } from '@/Components/data/FilterToolbar';
import { KpiCard } from '@/Components/data/KpiCard';
import { SortableHeader, type Sort } from '@/Components/data/SortableHeader';
import { TableShell } from '@/Components/data/TableShell';
import { useConfirm } from '@/Components/ui/confirm';
import { AppLayout } from '@/Layouts/AppLayout';
import { downloadCsv } from '@/lib/csv';
import { formatDate, today } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { SharedProps } from '@/types';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    status: string;
    departments: string[];
    createdAt: string | null;
}

type StatusFilter = 'all' | 'active' | 'suspended';
type SortKey = 'name' | 'role' | 'status' | 'created';

/** Roles that carry approval authority — the two the KPI strip counts separately. */
const PRIVILEGED = ['Administrator', 'Manager'];

/**
 * The organization's people — `designs/33_users.html` (archetype B).
 *
 * Search, role/status chips and sorting are client-side over the rows already loaded; the backend
 * returns every user in the org (there is no `paginate()` anywhere yet, which is separate work).
 *
 * Add and edit stay on their own routes rather than becoming the mockup's modals: `/settings/users/create`
 * and `/settings/users/{user}/edit` are real controller actions with their own policies, and
 * collapsing them into a dialog would be a routing change, not a styling one.
 */
export default function Index({ users }: { users: UserRow[] }) {
    const me = usePage<SharedProps>().props.auth.user;
    const confirm = useConfirm();

    const [query, setQuery] = useState('');
    const [panel, setPanel] = useState(false);
    const [role, setRole] = useState('all');
    const [status, setStatus] = useState<StatusFilter>('all');
    const [sort, setSort] = useState<Sort<SortKey>>({ key: 'name', dir: 'asc' });

    const kpis = useMemo(
        () => ({
            active: users.filter((one) => one.status === 'active').length,
            privileged: users.filter((one) => one.role !== null && PRIVILEGED.includes(one.role)).length,
            suspended: users.filter((one) => one.status !== 'active').length,
        }),
        [users],
    );

    /** The role chips are the roles actually in use, so an unused role never shows an empty filter. */
    const roleOptions = useMemo(() => {
        const present = [...new Set(users.map((one) => one.role).filter((one): one is string => one !== null))];

        return [{ value: 'all', label: 'All roles' }, ...present.sort().map((one) => ({ value: one, label: one }))];
    }, [users]);

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        const filtered = users.filter((user) => {
            if (role !== 'all' && user.role !== role) {
                return false;
            }
            if (status !== 'all' && user.status !== status) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return [user.name, user.email, user.role ?? '', ...user.departments]
                .join(' ')
                .toLowerCase()
                .includes(term);
        });

        const direction = sort.dir === 'asc' ? 1 : -1;

        return [...filtered].sort((a, b) => {
            if (sort.key === 'created') {
                return direction * (a.createdAt ?? '').localeCompare(b.createdAt ?? '');
            }
            if (sort.key === 'role') {
                return direction * (a.role ?? '').localeCompare(b.role ?? '');
            }
            if (sort.key === 'status') {
                return direction * a.status.localeCompare(b.status);
            }

            return direction * a.name.localeCompare(b.name);
        });
    }, [users, query, role, status, sort]);

    const activeFilterCount = (role === 'all' ? 0 : 1) + (status === 'all' ? 0 : 1);

    function toggleSort(key: SortKey) {
        setSort((current) =>
            current.key === key
                ? { key, dir: current.dir === 'asc' ? 'desc' : 'asc' }
                : { key, dir: 'asc' },
        );
    }

    function clearFilters() {
        setQuery('');
        setRole('all');
        setStatus('all');
    }

    function exportCsv() {
        downloadCsv(
            `users-${today()}.csv`,
            ['Name', 'Email', 'Role', 'Departments', 'Status', 'Added'],
            rows.map((user) => [
                user.name,
                user.email,
                user.role ?? '',
                user.departments.join(' | '),
                user.status,
                formatDate(user.createdAt),
            ]),
        );
    }

    async function destroy(user: UserRow) {
        const ok = await confirm({
            title: `Delete ${user.name}?`,
            description:
                'They lose access immediately. Records they entered stay in the reports under their name, and any task assigned to them needs reassigning.',
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/settings/users/${user.id}`, { preserveScroll: true });
        }
    }

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Settings' }, { label: 'Users' }]}
            search={{ placeholder: 'Search users…', value: query, onChange: setQuery }}
        >
            <Head title="Users" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Users</div>
                    <div className="page-subtitle">
                        Everyone in your organization, with the role that decides what they may do and
                        the departments that decide where they may do it.
                    </div>
                </div>
                <div className="page-actions">
                    <button type="button" className="toolbar-btn" onClick={exportCsv} disabled={rows.length === 0}>
                        <Download aria-hidden /> Export
                    </button>
                    <Link className="btn-add" href="/settings/users/create">
                        <Plus aria-hidden /> Add user
                    </Link>
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard label="USERS" value={users.length} sub="In this organization" icon={Users} tone="primary" />
                <KpiCard
                    label="ACTIVE"
                    value={kpis.active}
                    sub="Able to sign in right now"
                    icon={CircleCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="APPROVERS"
                    value={kpis.privileged}
                    sub="Administrators and managers"
                    icon={ShieldCheck}
                    tone="info"
                />
                <KpiCard
                    label="SUSPENDED"
                    value={kpis.suspended}
                    sub="Kept on the roster, blocked from signing in"
                    icon={UserRoundCog}
                    tone="warn"
                    modifier={kpis.suspended > 0 ? 'urgent' : undefined}
                />
            </div>

            <FilterToolbar
                search={{
                    value: query,
                    onChange: setQuery,
                    placeholder: 'Search by name, email, role or department…',
                }}
                filtersOpen={panel}
                onToggleFilters={() => setPanel((open) => !open)}
                activeFilterCount={activeFilterCount}
            />

            <FilterPanel
                open={panel}
                onClear={clearFilters}
                clearDisabled={activeFilterCount === 0 && query === ''}
            >
                <FilterChipGroup title="ROLE" value={role} onChange={setRole} options={roleOptions} />
                <FilterChipGroup<StatusFilter>
                    title="ACCOUNT STATUS"
                    value={status}
                    onChange={setStatus}
                    options={[
                        { value: 'all', label: 'All' },
                        { value: 'active', label: 'Active', color: 'var(--ok)' },
                        { value: 'suspended', label: 'Suspended', color: 'var(--warn)' },
                    ]}
                />
            </FilterPanel>

            <TableShell count={rows.length} noun="user">
                {users.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={UserCog}
                        title="No users yet"
                        description="Add your colleagues and give each one a role and the departments they work in."
                        action={
                            <Link className="btn-add" href="/settings/users/create">
                                <Plus aria-hidden /> Add user
                            </Link>
                        }
                    />
                ) : rows.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={SearchX}
                        title="No user matches this filter"
                        description="Try another name or email, or set the role and status filters back to All."
                        action={
                            <button type="button" className="btn-add" onClick={clearFilters}>
                                Clear filters
                            </button>
                        }
                    />
                ) : (
                    <table className="data-table">
                        <thead>
                            <tr>
                                <SortableHeader label="User" sortKey="name" sort={sort} onSort={toggleSort} />
                                <SortableHeader
                                    label="Role"
                                    sortKey="role"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={150}
                                />
                                <th style={{ width: 210 }}>Departments</th>
                                <SortableHeader
                                    label="Status"
                                    sortKey="status"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={130}
                                />
                                <SortableHeader
                                    label="Added"
                                    sortKey="created"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={120}
                                />
                                <th style={{ width: 92 }} />
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((user) => {
                                const isMe = me?.id === user.id;

                                return (
                                    <tr key={user.id}>
                                        <td>
                                            <div className="cell-person">
                                                <div
                                                    className={`cell-avatar${user.status === 'active' ? '' : ' suspended'}`}
                                                    style={{ background: 'var(--primary)' }}
                                                    aria-hidden
                                                >
                                                    {initials(user.name)}
                                                </div>
                                                <div className="min-w-0">
                                                    <Link
                                                        className="cell-name"
                                                        href={`/settings/users/${user.id}/edit`}
                                                    >
                                                        {user.name}
                                                    </Link>
                                                    <div className="cell-email">{user.email}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span
                                                className={`status-pill ${user.role === 'Administrator' ? 'st-active' : 'st-info'}`}
                                            >
                                                <span className="dot" aria-hidden />
                                                {user.role ?? 'No role'}
                                            </span>
                                        </td>
                                        <td>
                                            {user.departments.length === 0 ? (
                                                <span
                                                    style={{
                                                        fontSize: 12,
                                                        color:
                                                            user.role === 'Administrator'
                                                                ? 'var(--muted)'
                                                                : 'var(--warn-ink)',
                                                    }}
                                                >
                                                    {user.role === 'Administrator'
                                                        ? 'Whole organization'
                                                        : 'No scope yet'}
                                                </span>
                                            ) : (
                                                <>
                                                    <span className="tag">{user.departments[0]}</span>
                                                    {user.departments.length > 1 && (
                                                        <span className="tag more">
                                                            +{user.departments.length - 1}
                                                        </span>
                                                    )}
                                                </>
                                            )}
                                        </td>
                                        <td>
                                            <span
                                                className={`status-pill ${user.status === 'active' ? 'st-active' : 'st-pending'}`}
                                            >
                                                <span className="dot" aria-hidden />
                                                {user.status === 'active' ? 'Active' : 'Suspended'}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="mono" style={{ fontSize: 12 }}>
                                                {formatDate(user.createdAt)}
                                            </span>
                                        </td>
                                        <td>
                                            <div className="node-actions">
                                                <Link
                                                    className="row-menu-btn"
                                                    href={`/settings/users/${user.id}/edit`}
                                                    title={`Edit ${user.name}`}
                                                    aria-label={`Edit ${user.name}`}
                                                >
                                                    <Pencil aria-hidden />
                                                </Link>
                                                {!isMe && (
                                                    <button
                                                        type="button"
                                                        className="row-menu-btn"
                                                        title={`Delete ${user.name}`}
                                                        aria-label={`Delete ${user.name}`}
                                                        onClick={() => destroy(user)}
                                                    >
                                                        <Trash2 aria-hidden />
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                )}
            </TableShell>

            <div className="note info" style={{ marginTop: 14 }}>
                <ShieldCheck aria-hidden />
                <div>
                    The role decides <b>what</b> a person may do; their departments decide <b>where</b>.
                    Administrators are not department-scoped and see the whole organization; everyone
                    else only ever sees the activities, records and findings of the departments listed
                    against their name — which means a non-admin with no department sees nothing at
                    all. You cannot delete your own account.
                </div>
            </div>
        </AppLayout>
    );
}
