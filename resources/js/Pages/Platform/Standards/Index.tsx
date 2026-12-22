import { Head, router, useForm } from '@inertiajs/react';
import {
    ChartColumn,
    CircleCheck,
    ListChecks,
    Pencil,
    Plus,
    Power,
    ShieldCheck,
    TriangleAlert,
    X,
} from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';

import { DistributionBars, type DistributionRow } from '@/Components/data/DistributionBars';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { useConfirm } from '@/Components/ui/confirm';
import { PlatformLayout } from '@/Layouts/PlatformLayout';

interface StandardRow {
    id: number;
    name: string;
    isActive: boolean;
    /** Client organizations that have this system activated inside their workspace. */
    orgCount: number;
}

interface IndexProps {
    standards: StandardRow[];
}

/** How many rows the "most used" card shows. */
const TOP_USED = 5;

/**
 * The standards catalog — `designs/09_console_standards.html` (super-admin only).
 *
 * This is the curated list onboarding and every tenant's setup wizard pick from, instead of
 * free-typed text. Create, rename, and activate or deactivate. There is no delete: deactivating
 * removes a standard from new dropdowns while the organizations already running it carry on
 * untouched, because their whole structure and record history is built on it.
 */
export default function Index({ standards }: IndexProps) {
    const create = useForm({ name: '' });
    const [editingId, setEditingId] = useState<number | null>(null);
    const edit = useForm({ name: '' });
    const confirm = useConfirm();

    function submitCreate(e: FormEvent) {
        e.preventDefault();
        create.post('/standards', { preserveScroll: true, onSuccess: () => create.reset() });
    }

    function startEdit(standard: StandardRow) {
        setEditingId(standard.id);
        edit.setData('name', standard.name);
        edit.clearErrors();
    }

    function submitEdit(e: FormEvent) {
        e.preventDefault();
        if (editingId === null) return;
        edit.put(`/standards/${editingId}`, { preserveScroll: true, onSuccess: () => setEditingId(null) });
    }

    /**
     * Deactivating asks first — it changes what every future client is offered, and the count of
     * organizations already running the standard is exactly the context needed to decide. The
     * dialog spells out that those organizations are unaffected, so the answer is informed rather
     * than nervous. Reactivating stays a single click: it only widens the choice.
     */
    async function setActive(standard: StandardRow) {
        if (standard.isActive) {
            const ok = await confirm({
                title: `Deactivate ${standard.name}?`,
                description:
                    standard.orgCount > 0
                        ? `It stops being offered when a new client is onboarded or runs its setup wizard. The ${standard.orgCount} organization${standard.orgCount === 1 ? '' : 's'} already running it keep it — their departments, processes and records are built on it. You can make it available again at any time.`
                        : 'It stops being offered when a new client is onboarded or runs its setup wizard. No organization runs it today, so nothing else changes. You can make it available again at any time.',
                confirmLabel: 'Deactivate',
                destructive: true,
            });
            if (!ok) {
                return;
            }
        }

        router.patch(
            `/standards/${standard.id}/active`,
            { active: !standard.isActive },
            { preserveScroll: true },
        );
    }

    const totals = useMemo(() => {
        const active = standards.filter((one) => one.isActive).length;
        const inUse = standards.filter((one) => one.orgCount > 0).length;

        return { active, inUse, unused: standards.length - inUse };
    }, [standards]);

    const usageRows: DistributionRow[] = useMemo(() => {
        const used = standards.filter((one) => one.orgCount > 0).sort((a, b) => b.orgCount - a.orgCount);
        const max = Math.max(1, ...used.map((one) => one.orgCount));

        return used.slice(0, TOP_USED).map((one) => ({
            label: one.name,
            meta: String(one.orgCount),
            percent: (one.orgCount / max) * 100,
        }));
    }, [standards]);

    return (
        <PlatformLayout breadcrumbs={[{ label: 'Standards' }]}>
            <Head title="Standards" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Standards</div>
                    <div className="page-subtitle">
                        The catalog a client picks its management system from — at onboarding, and again
                        in the setup wizard.
                    </div>
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="STANDARDS"
                    value={standards.length}
                    sub="In the catalog"
                    icon={ListChecks}
                    tone="primary"
                />
                <KpiCard
                    label="AVAILABLE"
                    value={totals.active}
                    sub="Offered to clients right now"
                    icon={CircleCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="IN USE"
                    value={totals.inUse}
                    sub="Activated in at least one workspace"
                    icon={ShieldCheck}
                    tone="info"
                />
                <KpiCard
                    label="UNUSED"
                    value={totals.unused}
                    sub="In the catalog but no client runs them"
                    icon={TriangleAlert}
                    tone="warn"
                />
            </div>

            <div className="grid-2">
                <div className="card">
                    <div className="card-header">
                        <div className="card-title-block">
                            <div className="title">
                                <span className="title-ic" aria-hidden>
                                    <ListChecks />
                                </span>
                                Catalog
                            </div>
                            <div className="subtitle">
                                {standards.length === 0
                                    ? 'Nothing in the catalog yet'
                                    : `${totals.active} available of ${standards.length}`}
                            </div>
                        </div>
                    </div>
                    <div className="card-body" style={{ paddingTop: 6 }}>
                        {standards.length === 0 ? (
                            <EmptyPanel
                                inset
                                icon={ListChecks}
                                title="No standards yet"
                                description="Add the first one — ISO 9001:2015, for example — so clients have something to choose at onboarding."
                            />
                        ) : (
                            standards.map((standard) =>
                                editingId === standard.id ? (
                                    <form
                                        className="list-row"
                                        onSubmit={submitEdit}
                                        key={standard.id}
                                        noValidate
                                    >
                                        <div className="lr-main">
                                            <label htmlFor={`rename-${standard.id}`} className="sr-only">
                                                Rename {standard.name}
                                            </label>
                                            <input
                                                id={`rename-${standard.id}`}
                                                className={`form-input${edit.errors.name ? ' error' : ''}`}
                                                value={edit.data.name}
                                                onChange={(e) => edit.setData('name', e.target.value)}
                                                aria-invalid={Boolean(edit.errors.name)}
                                                // Focus follows the explicit "Rename" click that
                                                // swapped this row into a form — the case the
                                                // no-autofocus rule exists to allow.
                                                ref={(element) => {
                                                    element?.focus();
                                                }}
                                            />
                                            {edit.errors.name && (
                                                <div className="field-error">{edit.errors.name}</div>
                                            )}
                                        </div>
                                        <button
                                            type="submit"
                                            className="btn-add"
                                            disabled={edit.processing || edit.data.name.trim() === ''}
                                        >
                                            Save
                                        </button>
                                        <button
                                            type="button"
                                            className="row-menu-btn is-active"
                                            aria-label="Cancel rename"
                                            onClick={() => setEditingId(null)}
                                        >
                                            <X aria-hidden />
                                        </button>
                                    </form>
                                ) : (
                                    <div className="list-row" key={standard.id}>
                                        <div
                                            className={`sq-ic ${standard.isActive ? 'primary' : ''}`}
                                            aria-hidden
                                        >
                                            <ShieldCheck />
                                        </div>
                                        <div className="lr-main">
                                            <div className="lr-title">{standard.name}</div>
                                            <div className="lr-sub">
                                                {standard.orgCount === 0
                                                    ? 'No client runs it yet'
                                                    : `${standard.orgCount} organization${standard.orgCount === 1 ? '' : 's'} running it`}
                                            </div>
                                        </div>
                                        <span
                                            className={`status-pill ${standard.isActive ? 'st-active' : 'st-inactive'}`}
                                        >
                                            <span className="dot" aria-hidden />
                                            {standard.isActive ? 'Available' : 'Withdrawn'}
                                        </span>
                                        <div className="node-actions">
                                            <button
                                                type="button"
                                                className="row-menu-btn is-active"
                                                title={`Rename ${standard.name}`}
                                                aria-label={`Rename ${standard.name}`}
                                                onClick={() => startEdit(standard)}
                                            >
                                                <Pencil aria-hidden />
                                            </button>
                                            <button
                                                type="button"
                                                className="row-menu-btn is-active"
                                                title={
                                                    standard.isActive
                                                        ? `Deactivate ${standard.name}`
                                                        : `Reactivate ${standard.name}`
                                                }
                                                aria-label={
                                                    standard.isActive
                                                        ? `Deactivate ${standard.name}`
                                                        : `Reactivate ${standard.name}`
                                                }
                                                onClick={() => setActive(standard)}
                                            >
                                                <Power aria-hidden />
                                            </button>
                                        </div>
                                    </div>
                                ),
                            )
                        )}
                    </div>
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Plus />
                                    </span>
                                    Add a standard
                                </div>
                                <div className="subtitle">
                                    It appears in every client’s picker immediately
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <form onSubmit={submitCreate} noValidate>
                                <div className="form-field">
                                    <label htmlFor="standard_name">
                                        Name <span className="req">*</span>
                                    </label>
                                    <input
                                        id="standard_name"
                                        className={`form-input${create.errors.name ? ' error' : ''}`}
                                        placeholder="e.g. ISO 9001:2015"
                                        value={create.data.name}
                                        onChange={(e) => create.setData('name', e.target.value)}
                                        aria-invalid={Boolean(create.errors.name)}
                                    />
                                    {create.errors.name ? (
                                        <div className="field-error">{create.errors.name}</div>
                                    ) : (
                                        <div className="field-hint">
                                            Write it as it appears on the certificate, name and edition
                                            together — <span className="ltr">ISO 9001:2015</span>.
                                        </div>
                                    )}
                                </div>
                                <button
                                    type="submit"
                                    className="btn-add"
                                    style={{ width: '100%', justifyContent: 'center', marginTop: 18 }}
                                    disabled={create.processing}
                                >
                                    <Plus aria-hidden />
                                    {create.processing ? 'Adding…' : 'Add to catalog'}
                                </button>
                            </form>
                        </div>
                    </div>

                    <div className="note warn">
                        <TriangleAlert aria-hidden />
                        <div>
                            Withdrawing a standard only stops it being offered to new accounts. Every
                            organization already running it carries on unchanged — its departments,
                            processes and record history are built on that system, so there is no delete.
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ChartColumn />
                                    </span>
                                    Most used
                                </div>
                                <div className="subtitle">
                                    Client organizations running each system today
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            {usageRows.length === 0 ? (
                                <div className="note info">
                                    <ShieldCheck aria-hidden />
                                    <div>
                                        No client has activated a management system yet — the counts fill
                                        in as organizations complete their setup.
                                    </div>
                                </div>
                            ) : (
                                <DistributionBars rows={usageRows} />
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </PlatformLayout>
    );
}
