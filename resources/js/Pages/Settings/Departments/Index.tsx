import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Building2,
    Download,
    Info,
    Network,
    Pencil,
    Plus,
    SearchX,
    TriangleAlert,
    Trash2,
    UserRoundCheck,
    Users,
} from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { FilterChipGroup, FilterPanel } from '@/Components/data/FilterPanel';
import { FilterToolbar } from '@/Components/data/FilterToolbar';
import { KpiCard } from '@/Components/data/KpiCard';
import { SortableHeader, type Sort } from '@/Components/data/SortableHeader';
import { TableShell } from '@/Components/data/TableShell';
import { Modal } from '@/Components/ui/Modal';
import { useConfirm } from '@/Components/ui/confirm';
import { AppLayout } from '@/Layouts/AppLayout';
import { downloadCsv } from '@/lib/csv';
import { today } from '@/lib/dates';

interface Option {
    id: number;
    name: string;
}

interface DepartmentRow {
    id: number;
    name: string;
    code: string;
    managerId: number | null;
    manager: string | null;
    plannedUserCount: number;
    usersCount: number;
}

interface IndexProps {
    departments: DepartmentRow[];
    managers: Option[];
}

type StaffingFilter = 'all' | 'managed' | 'unmanaged' | 'empty';
type SortKey = 'name' | 'manager' | 'users';

/**
 * Departments — `designs/34_departments.html` (archetype B).
 *
 * A department is the org's scoping unit: it is shared across every management system, and a
 * non-admin only ever sees the processes, activities, records and findings of the departments
 * listed against their name. Creating and editing happen in the design system's modal, matching
 * the mockup; both still post to the same routes as before.
 */
export default function Index({ departments, managers }: IndexProps) {
    const [editing, setEditing] = useState<DepartmentRow | null>(null);
    const [open, setOpen] = useState(false);

    const [query, setQuery] = useState('');
    const [panel, setPanel] = useState(false);
    const [staffing, setStaffing] = useState<StaffingFilter>('all');
    const [sort, setSort] = useState<Sort<SortKey>>({ key: 'name', dir: 'asc' });

    const confirm = useConfirm();

    const form = useForm<{
        name: string;
        code: string;
        manager_id: number | '';
        planned_user_count: number;
    }>({ name: '', code: '', manager_id: '', planned_user_count: 0 });

    const totals = useMemo(
        () => ({
            users: departments.reduce((sum, one) => sum + one.usersCount, 0),
            planned: departments.reduce((sum, one) => sum + one.plannedUserCount, 0),
            managed: departments.filter((one) => one.managerId !== null).length,
            empty: departments.filter((one) => one.usersCount === 0).length,
        }),
        [departments],
    );

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        const filtered = departments.filter((department) => {
            if (staffing === 'managed' && department.managerId === null) {
                return false;
            }
            if (staffing === 'unmanaged' && department.managerId !== null) {
                return false;
            }
            if (staffing === 'empty' && department.usersCount > 0) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return [department.name, department.code, department.manager ?? '']
                .join(' ')
                .toLowerCase()
                .includes(term);
        });

        const direction = sort.dir === 'asc' ? 1 : -1;

        return [...filtered].sort((a, b) => {
            if (sort.key === 'users') {
                return direction * (a.usersCount - b.usersCount);
            }
            if (sort.key === 'manager') {
                return direction * (a.manager ?? '').localeCompare(b.manager ?? '');
            }

            return direction * a.name.localeCompare(b.name);
        });
    }, [departments, query, staffing, sort]);

    function toggleSort(key: SortKey) {
        setSort((current) =>
            current.key === key
                ? { key, dir: current.dir === 'asc' ? 'desc' : 'asc' }
                : { key, dir: 'asc' },
        );
    }

    function clearFilters() {
        setQuery('');
        setStaffing('all');
    }

    function exportCsv() {
        downloadCsv(
            `departments-${today()}.csv`,
            ['Department', 'Code', 'Manager', 'Users', 'Planned'],
            rows.map((department) => [
                department.name,
                department.code,
                department.manager ?? '',
                String(department.usersCount),
                String(department.plannedUserCount),
            ]),
        );
    }

    function openCreate() {
        form.reset();
        form.clearErrors();
        setEditing(null);
        setOpen(true);
    }

    function openEdit(department: DepartmentRow) {
        form.setData({
            name: department.name,
            code: department.code,
            manager_id: department.managerId ?? '',
            planned_user_count: department.plannedUserCount,
        });
        form.clearErrors();
        setEditing(department);
        setOpen(true);
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => setOpen(false) };
        if (editing) {
            form.put(`/settings/departments/${editing.id}`, options);
        } else {
            form.post('/settings/departments', options);
        }
    }

    async function destroy(department: DepartmentRow) {
        const ok = await confirm({
            title: `Delete ${department.name}?`,
            description:
                'Its processes, activities and their fields go with it, and its users lose their scope. Records already entered stay in the reports.',
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/settings/departments/${department.id}`, { preserveScroll: true });
        }
    }

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Settings' }, { label: 'Departments' }]}
            search={{ placeholder: 'Search departments…', value: query, onChange: setQuery }}
        >
            <Head title="Departments" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Departments</div>
                    <div className="page-subtitle">
                        Your organization&rsquo;s units. A department is shared across every management
                        system, and it is what decides who sees which processes and records.
                    </div>
                </div>
                <div className="page-actions">
                    <button
                        type="button"
                        className="toolbar-btn"
                        onClick={exportCsv}
                        disabled={rows.length === 0}
                    >
                        <Download aria-hidden /> Export
                    </button>
                    <Link className="toolbar-btn" href="/settings/structure">
                        <Network aria-hidden /> Processes &amp; activities
                    </Link>
                    <button type="button" className="btn-add" onClick={openCreate}>
                        <Plus aria-hidden /> Add department
                    </button>
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="DEPARTMENTS"
                    value={departments.length}
                    sub="Scoping units in this organization"
                    icon={Building2}
                    tone="primary"
                />
                <KpiCard
                    label="USERS"
                    value={totals.users}
                    sub={`Assigned across departments${totals.planned > 0 ? ` · ${totals.planned} planned` : ''}`}
                    icon={Users}
                    tone="info"
                    href="/settings/users"
                />
                <KpiCard
                    label="MANAGED"
                    value={totals.managed}
                    sub="Have a manager who can approve and close"
                    icon={UserRoundCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="UNSTAFFED"
                    value={totals.empty}
                    sub="No user assigned — nobody can enter their data"
                    icon={TriangleAlert}
                    tone="warn"
                    modifier={totals.empty > 0 ? 'urgent' : undefined}
                />
            </div>

            <FilterToolbar
                search={{
                    value: query,
                    onChange: setQuery,
                    placeholder: 'Search by department, code or manager…',
                }}
                filtersOpen={panel}
                onToggleFilters={() => setPanel((isOpen) => !isOpen)}
                activeFilterCount={staffing === 'all' ? 0 : 1}
            />

            <FilterPanel
                open={panel}
                onClear={clearFilters}
                clearDisabled={staffing === 'all' && query === ''}
            >
                <FilterChipGroup<StaffingFilter>
                    title="STAFFING"
                    value={staffing}
                    onChange={setStaffing}
                    options={[
                        { value: 'all', label: 'All' },
                        { value: 'managed', label: 'Has a manager', color: 'var(--ok)' },
                        { value: 'unmanaged', label: 'No manager', color: 'var(--warn)' },
                        { value: 'empty', label: 'No users', color: 'var(--danger)' },
                    ]}
                />
            </FilterPanel>

            <TableShell
                count={rows.length}
                noun="department"
                actions={
                    <span style={{ fontSize: 12, color: 'var(--muted)', fontWeight: 500 }}>
                        <b className="num">{totals.users}</b> users assigned in total
                    </span>
                }
            >
                {departments.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={Building2}
                        title="No departments yet"
                        description="A department is what scopes access. Add the first one, then give it processes and activities."
                        action={
                            <button type="button" className="btn-add" onClick={openCreate}>
                                <Plus aria-hidden /> Add department
                            </button>
                        }
                    />
                ) : rows.length === 0 ? (
                    <EmptyPanel
                        inset
                        icon={SearchX}
                        title="No department matches this filter"
                        description="Try another name or code, or set the staffing filter back to All."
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
                                <SortableHeader label="Department" sortKey="name" sort={sort} onSort={toggleSort} />
                                <SortableHeader
                                    label="Manager"
                                    sortKey="manager"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={190}
                                />
                                <SortableHeader
                                    label="Users"
                                    sortKey="users"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={100}
                                />
                                <th style={{ width: 180 }}>Against plan</th>
                                <th style={{ width: 92 }} />
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((department) => {
                                const planned = department.plannedUserCount;
                                const filled =
                                    planned > 0
                                        ? Math.min(100, Math.round((department.usersCount / planned) * 100))
                                        : null;

                                return (
                                    <tr key={department.id}>
                                        <td>
                                            <div className="cell-name">{department.name}</div>
                                            <div className="cell-role ltr">{department.code}</div>
                                        </td>
                                        <td>
                                            {department.manager === null ? (
                                                <span style={{ fontSize: 12, color: 'var(--warn-ink)' }}>
                                                    No manager
                                                </span>
                                            ) : (
                                                <span style={{ fontSize: 12.5 }}>{department.manager}</span>
                                            )}
                                        </td>
                                        <td>
                                            <span className="num">{department.usersCount}</span>
                                        </td>
                                        <td>
                                            {filled === null ? (
                                                <span style={{ fontSize: 12, color: 'var(--muted)' }}>
                                                    No plan set
                                                </span>
                                            ) : (
                                                <>
                                                    <div
                                                        className={`bar${filled >= 100 ? ' ok' : filled >= 50 ? '' : ' warn'}`}
                                                    >
                                                        <span style={{ width: `${filled}%` }} />
                                                    </div>
                                                    <div
                                                        className="mono"
                                                        style={{
                                                            fontSize: 11,
                                                            color: 'var(--muted)',
                                                            marginTop: 4,
                                                        }}
                                                    >
                                                        {department.usersCount} / {planned}
                                                    </div>
                                                </>
                                            )}
                                        </td>
                                        <td>
                                            <div className="node-actions">
                                                <button
                                                    type="button"
                                                    className="row-menu-btn"
                                                    title={`Edit ${department.name}`}
                                                    aria-label={`Edit ${department.name}`}
                                                    onClick={() => openEdit(department)}
                                                >
                                                    <Pencil aria-hidden />
                                                </button>
                                                <button
                                                    type="button"
                                                    className="row-menu-btn"
                                                    title={`Delete ${department.name}`}
                                                    aria-label={`Delete ${department.name}`}
                                                    onClick={() => destroy(department)}
                                                >
                                                    <Trash2 aria-hidden />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                )}
            </TableShell>

            <div className="note warn" style={{ marginTop: 14 }}>
                <TriangleAlert aria-hidden />
                <div>
                    Deleting a department is wide-reaching: its processes, activities and their fields
                    are removed with it, and its users lose that scope. If the goal is to stop one
                    person, suspend them on the Users page instead.
                </div>
            </div>

            <Modal
                open={open}
                onClose={() => setOpen(false)}
                title={editing ? `Edit ${editing.name}` : 'New department'}
                footer={
                    <>
                        <button type="button" className="btn-secondary" onClick={() => setOpen(false)}>
                            Cancel
                        </button>
                        <button
                            type="submit"
                            form="department-form"
                            className="btn-add"
                            disabled={form.processing}
                        >
                            {editing ? 'Save changes' : 'Create department'}
                        </button>
                    </>
                }
            >
                <form id="department-form" onSubmit={submit} noValidate>
                    <div className="form-row">
                        <div className="form-field">
                            <label htmlFor="department_name">
                                Name <span className="req">*</span>
                            </label>
                            <input
                                id="department_name"
                                className={`form-input${form.errors.name ? ' error' : ''}`}
                                placeholder="e.g. Maintenance and Operations"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                aria-invalid={Boolean(form.errors.name)}
                            />
                            {form.errors.name ? (
                                <div className="field-error">{form.errors.name}</div>
                            ) : (
                                <div className="field-hint">
                                    Use the name your staff already know from the org chart.
                                </div>
                            )}
                        </div>

                        <div className="form-field">
                            <label htmlFor="department_code">
                                Code <span className="req">*</span>
                            </label>
                            <input
                                id="department_code"
                                className={`form-input mono${form.errors.code ? ' error' : ''}`}
                                placeholder="MNT"
                                value={form.data.code}
                                onChange={(e) => form.setData('code', e.target.value)}
                                aria-invalid={Boolean(form.errors.code)}
                            />
                            {form.errors.code ? (
                                <div className="field-error">{form.errors.code}</div>
                            ) : (
                                <div className="field-hint">
                                    A short unique tag used on records and exports.
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="form-row" style={{ marginTop: 14 }}>
                        <div className="form-field">
                            <label htmlFor="manager_id">Manager</label>
                            <select
                                id="manager_id"
                                className="form-select"
                                value={form.data.manager_id}
                                onChange={(e) =>
                                    form.setData(
                                        'manager_id',
                                        e.target.value === '' ? '' : Number(e.target.value),
                                    )
                                }
                            >
                                <option value="">No manager</option>
                                {managers.map((manager) => (
                                    <option key={manager.id} value={manager.id}>
                                        {manager.name}
                                    </option>
                                ))}
                            </select>
                            <div className="field-hint">
                                The manager approves and closes findings inside this department.
                            </div>
                        </div>

                        <div className="form-field">
                            <label htmlFor="planned_user_count">Planned headcount</label>
                            <input
                                id="planned_user_count"
                                type="number"
                                min={0}
                                className={`form-input num${form.errors.planned_user_count ? ' error' : ''}`}
                                value={form.data.planned_user_count}
                                onChange={(e) =>
                                    form.setData('planned_user_count', Number(e.target.value) || 0)
                                }
                                aria-invalid={Boolean(form.errors.planned_user_count)}
                            />
                            {form.errors.planned_user_count ? (
                                <div className="field-error">{form.errors.planned_user_count}</div>
                            ) : (
                                <div className="field-hint">
                                    How many people you expect here — the table compares it to reality.
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="note info" style={{ marginTop: 16 }}>
                        <Info aria-hidden />
                        <div>
                            A new department starts with no processes. Give it processes and activities
                            from Settings &rarr; Structure before anyone can record data against it.
                        </div>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
