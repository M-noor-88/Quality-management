import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    Database,
    FileText,
    FilePlus2,
    LayoutGrid,
    ListChecks,
    Lock,
    Paperclip,
    Pencil,
    Search,
    SearchX,
    Sigma,
    SlidersHorizontal,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { DynamicFormRenderer } from '@/Components/forms/DynamicFormRenderer';
import { RecordFieldValues } from '@/Components/forms/RecordFieldValues';
import { RecordFilterBar } from '@/Components/forms/RecordFilterBar';
import { useConfirm } from '@/Components/ui/confirm';
import { SlidePanel } from '@/Components/ui/SlidePanel';
import { AppLayout } from '@/Layouts/AppLayout';
import { formatDate, formatDateTime } from '@/lib/dates';
import type { DataEntryFormValues } from '@/lib/dynamicForm';
import {
    fieldValueText,
    filledFieldCount,
    hasActiveRecordFilters,
    recordEvidence,
    summaryFields,
} from '@/lib/records';
import type {
    ActivityRecordNode,
    ActivityStatus,
    DataEntryCapabilities,
    FieldNode,
    RecordFilterOptions,
    RecordFilterValues,
    SharedProps,
} from '@/types';

interface DataEntryActivityProps {
    activity: {
        id: number;
        name: string;
        code: string;
        status: ActivityStatus;
        processName: string | null;
        managementSystemName: string | null;
        departmentName: string | null;
    };
    fields: FieldNode[];
    records: ActivityRecordNode[];
    filters: RecordFilterValues;
    filterOptions: RecordFilterOptions;
    currentUserId: number;
    can: DataEntryCapabilities;
}

const VISIT = { preserveScroll: true } as const;

/**
 * One activity's data-entry screen — `designs/22_data_entry_record.html` (archetype C: the form
 * on the left, the entry history on the right).
 *
 * The whole screen is field-agnostic, which is the point: an activity defines its own fields, so
 * nothing here hardcodes a column, a count or an order. The form is a two-column grid built from
 * the field config; a history row summarises a record using whichever fields the organization
 * marked as report/dashboard fields; and the full value set opens in a slide-over `.info-grid`
 * that reflows for five fields or fifty.
 *
 * Every mutation stays server-gated — the controls here only reflect what `can` already allows.
 */
export default function DataEntryActivity({
    activity,
    fields,
    records,
    filters,
    filterOptions,
    currentUserId,
    can,
}: DataEntryActivityProps) {
    const { props } = usePage<SharedProps>();
    const serverErrors = (props.errors ?? {}) as Record<string, string>;
    const user = props.auth.user;
    const isAdmin = user?.isAdmin ?? false;
    const canViewDashboards = isAdmin || (user?.permissions.includes('view_dashboard') ?? false);

    const [editing, setEditing] = useState<ActivityRecordNode | null>(null);
    const [viewing, setViewing] = useState<ActivityRecordNode | null>(null);
    const [query, setQuery] = useState('');
    const [showFilters, setShowFilters] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [formKey, setFormKey] = useState(0);
    const confirm = useConfirm();

    const todayIso = new Date().toISOString().slice(0, 10);
    const context = [activity.managementSystemName, activity.departmentName, activity.processName]
        .filter(Boolean)
        .join(' › ');
    const filtersActive = hasActiveRecordFilters(filters);
    const requiredCount = fields.filter((field) => field.isRequired).length;
    const headline = summaryFields(fields);
    /** This activity's configuration page — fields, calculated fields and schedule share it. */
    const configHref = `/structure/activities/${activity.id}/fields`;

    // Free-text search across the records already on the page. It reads *every* field's value, not a
    // fixed set of columns, so "Ahmed", "94.7%" and "2026-07" all find the same record on an activity
    // whose fields this page has never seen before. The period/contributor/status filters stay
    // server-side — those query the whole table; this only narrows what is loaded.
    const visible = useMemo(() => {
        const needle = query.trim().toLowerCase();
        if (needle === '') {
            return records;
        }

        return records.filter((record) =>
            [
                record.periodDate ?? '',
                record.createdByName ?? '',
                record.status,
                ...fields.map((field) => fieldValueText(field, record)),
            ]
                .join(' ')
                .toLowerCase()
                .includes(needle),
        );
    }, [records, fields, query]);

    /** The history is showing less than everything — either the search or the server filters. */
    const narrowed = filtersActive || query.trim() !== '';

    function persist(values: DataEntryFormValues) {
        const options = {
            ...VISIT,
            onStart: () => setSubmitting(true),
            onFinish: () => setSubmitting(false),
            onSuccess: () => {
                setEditing(null);
                setFormKey((key) => key + 1);
            },
        };

        // The typed form values are a valid Inertia payload (records of convertibles); cast past
        // the missing index signature.
        const payload = values as unknown as Parameters<typeof router.post>[1];

        if (editing) {
            router.put(`/data-entry/records/${editing.id}`, payload, options);
        } else {
            router.post(`/data-entry/activities/${activity.id}/records`, payload, options);
        }
    }

    async function destroy(record: ActivityRecordNode) {
        const ok = await confirm({
            title: 'Delete record',
            description: 'Delete this record? Any attached evidence is archived, not deleted.',
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            setViewing(null);
            router.delete(`/data-entry/records/${record.id}`, VISIT);
        }
    }

    const canEdit = (record: ActivityRecordNode): boolean =>
        can.editAny || (can.editOwn && record.createdBy === currentUserId);

    /** The one-line identity of a record in the history list. */
    function summarise(record: ActivityRecordNode): string {
        const parts = headline
            .map((field) => `${field.name}: ${fieldValueText(field, record)}`)
            .filter((part) => !part.endsWith('—'));

        return parts.length > 0 ? parts.join('  ·  ') : `Period ${formatDate(record.periodDate)}`;
    }

    function openForEdit(record: ActivityRecordNode) {
        setViewing(null);
        setEditing(record);
        setFormKey((key) => key + 1);
    }

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Data Entry', href: '/data-entry' }, { label: activity.name }]}
            search={
                records.length > 0
                    ? {
                          placeholder: 'Search these records…',
                          value: query,
                          onChange: setQuery,
                      }
                    : undefined
            }
        >
            <Head title={`${activity.name} — Data Entry`} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">{activity.name}</div>
                    <div className="page-subtitle">
                        {context || 'Not placed under a process yet'} · code{' '}
                        <span className="mono">{activity.code}</span>
                    </div>
                </div>
                <div className="page-actions">
                    <span
                        className={`status-pill ${activity.status === 'closed' ? 'st-inactive' : 'st-active'}`}
                    >
                        <span className="dot" aria-hidden />
                        {activity.status === 'closed' ? 'Closed' : 'Open'}
                    </span>

                    {canViewDashboards && (
                        <Link className="toolbar-btn" href={`/dashboards/activity/${activity.id}`}>
                            <LayoutGrid aria-hidden /> Dashboard
                        </Link>
                    )}
                    {/* All three land on this activity's own configuration page, each opening the
                        tab it names (`?tab=`) — the schedule used to point at the whole Structure
                        page, which left the reader to find the activity again. */}
                    {isAdmin && (
                        <>
                            <Link className="toolbar-btn" href={`${configHref}?tab=fields`}>
                                <ListChecks aria-hidden /> Fields
                            </Link>
                            <Link className="toolbar-btn" href={`${configHref}?tab=calculated`}>
                                <Sigma aria-hidden /> Calculation
                            </Link>
                            <Link className="toolbar-btn" href={`${configHref}?tab=schedule`}>
                                <CalendarClock aria-hidden /> Schedule
                            </Link>
                        </>
                    )}
                    <Link className="toolbar-btn" href="/data-entry">
                        <ArrowLeft aria-hidden /> All activities
                    </Link>
                </div>
            </div>

            {fields.length === 0 ? (
                <EmptyPanel
                    icon={ListChecks}
                    title="This activity has no fields yet"
                    description="An activity needs at least one field before anyone can record data against it. Fields are defined once, under Structure, and every record then follows them."
                    action={
                        isAdmin ? (
                            <Link className="btn-add" href={`${configHref}?tab=fields`}>
                                <ListChecks aria-hidden /> Define fields
                            </Link>
                        ) : undefined
                    }
                />
            ) : (
                <div className="grid-2">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        {editing ? <Pencil /> : <FilePlus2 />}
                                    </span>
                                    {editing ? 'Edit record' : 'New record'}
                                </div>
                                <div className="subtitle">
                                    {fields.length} field{fields.length === 1 ? '' : 's'}
                                    {requiredCount > 0 &&
                                        ` — the ${requiredCount} marked with a star ${requiredCount === 1 ? 'is' : 'are'} required`}
                                </div>
                            </div>
                            {editing && (
                                <span className="status-pill st-pending">
                                    <span className="dot" aria-hidden />
                                    Editing {formatDate(editing.periodDate)}
                                </span>
                            )}
                        </div>
                        <div className="card-body">
                            {editing ? (
                                <DynamicFormRenderer
                                    key={`edit-${editing.id}-${formKey}`}
                                    fields={fields}
                                    record={editing}
                                    defaultPeriod={todayIso}
                                    canUploadEvidence={can.uploadEvidence}
                                    processing={submitting}
                                    serverErrors={serverErrors}
                                    submitLabel="Update record"
                                    onSubmit={persist}
                                    onCancel={() => setEditing(null)}
                                />
                            ) : can.create ? (
                                <DynamicFormRenderer
                                    key={`new-${formKey}`}
                                    fields={fields}
                                    record={null}
                                    defaultPeriod={todayIso}
                                    canUploadEvidence={can.uploadEvidence}
                                    processing={submitting}
                                    serverErrors={serverErrors}
                                    submitLabel="Save record"
                                    onSubmit={persist}
                                />
                            ) : (
                                <div className="note info">
                                    <Lock aria-hidden />
                                    <div>
                                        You can read this activity’s records, but your role does not
                                        allow adding new ones. An admin can grant that from the
                                        Users page.
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Database />
                                    </span>
                                    Entry history
                                </div>
                                <div className="subtitle">
                                    {visible.length} record{visible.length === 1 ? '' : 's'}
                                    {narrowed ? ' matching' : ' entered so far'}
                                    {visible.length > 0 &&
                                        ' — select one to see every value and its evidence'}
                                </div>
                            </div>
                            {(records.length > 0 || filtersActive) && (
                                <button
                                    type="button"
                                    className={`toolbar-btn${showFilters || filtersActive ? ' on' : ''}`}
                                    style={{ flexShrink: 0 }}
                                    onClick={() => setShowFilters((open) => !open)}
                                    aria-expanded={showFilters}
                                >
                                    <SlidersHorizontal aria-hidden /> Filter
                                </button>
                            )}
                        </div>
                        <div className="card-body">
                            {records.length > 0 && (
                                <div className="search-box" style={{ marginBottom: 14 }}>
                                    <Search aria-hidden />
                                    <input
                                        type="search"
                                        value={query}
                                        placeholder="Search these records by any value…"
                                        aria-label="Search these records by any value"
                                        onChange={(event) => setQuery(event.target.value)}
                                    />
                                </div>
                            )}

                            {(showFilters || filtersActive) &&
                                (records.length > 0 || filtersActive) && (
                                    <div style={{ marginBottom: 18 }}>
                                        <RecordFilterBar
                                            action={`/data-entry/activities/${activity.id}`}
                                            options={filterOptions}
                                            filters={filters}
                                            only={['records', 'filters']}
                                        />
                                    </div>
                                )}

                            {visible.length === 0 ? (
                                <EmptyPanel
                                    inset
                                    icon={narrowed ? SearchX : Database}
                                    title={narrowed ? 'No record matches' : 'Nothing recorded yet'}
                                    description={
                                        query.trim() !== ''
                                            ? 'No value on any record contains that text. Clear the search to see the whole history.'
                                            : filtersActive
                                              ? 'Widen the period, or clear the contributor and status filters.'
                                              : 'Fill in the form beside this panel and the first record will appear here.'
                                    }
                                />
                            ) : (
                                visible.map((record) => {
                                    const evidence = recordEvidence(fields, record);
                                    const filled = filledFieldCount(fields, record);
                                    const submitted = record.status === 'submitted';

                                    return (
                                        <button
                                            type="button"
                                            className="list-link"
                                            key={record.id}
                                            onClick={() => setViewing(record)}
                                        >
                                            {/* Spans, not divs: only phrasing content is valid
                                                inside a <button>. `qms-bridge.css` restores the
                                                box behaviour the design assumes. */}
                                            <span
                                                className={`sq-ic ${submitted ? 'ok' : 'warn'}`}
                                                aria-hidden
                                            >
                                                <FileText />
                                            </span>
                                            <span className="lr-main">
                                                <span className="lr-title">
                                                    {summarise(record)}
                                                </span>
                                                <span className="lr-sub">
                                                    {record.createdByName ?? 'Unknown user'} ·{' '}
                                                    {filled} of {fields.length} fields
                                                    {evidence.length > 0 &&
                                                        ` · ${evidence.length} evidence file${evidence.length === 1 ? '' : 's'}`}
                                                </span>
                                            </span>
                                            <span className="lr-meta">
                                                {formatDate(record.periodDate)}
                                            </span>
                                            <span
                                                className={`status-pill ${submitted ? 'st-active' : 'st-inactive'}`}
                                            >
                                                <span className="dot" aria-hidden />
                                                {submitted ? 'Submitted' : 'Draft'}
                                            </span>
                                        </button>
                                    );
                                })
                            )}
                        </div>
                    </div>
                </div>
            )}

            <SlidePanel
                open={viewing !== null}
                onClose={() => setViewing(null)}
                icon={
                    <div className="sq-ic primary" aria-hidden>
                        <FileText />
                    </div>
                }
                title={viewing === null ? 'Record' : `Period ${formatDate(viewing.periodDate)}`}
                subtitle={
                    viewing === null
                        ? undefined
                        : `Entered by ${viewing.createdByName ?? 'an unknown user'} on ${formatDateTime(viewing.createdAt)}`
                }
                footer={
                    viewing === null ? undefined : (
                        <>
                            <div className="panel-footer-status">
                                <span
                                    className={`status-pill ${viewing.status === 'submitted' ? 'st-active' : 'st-inactive'}`}
                                >
                                    <span className="dot" aria-hidden />
                                    {viewing.status === 'submitted' ? 'Submitted' : 'Draft'}
                                </span>
                            </div>
                            {canEdit(viewing) && (
                                <button
                                    type="button"
                                    className="btn-add"
                                    onClick={() => openForEdit(viewing)}
                                >
                                    <Pencil aria-hidden /> Edit record
                                </button>
                            )}
                            {can.delete && (
                                <button
                                    type="button"
                                    className="btn-danger"
                                    onClick={() => void destroy(viewing)}
                                >
                                    <Trash2 aria-hidden /> Delete
                                </button>
                            )}
                        </>
                    )
                }
            >
                {viewing !== null && (
                    <>
                        <div className="panel-section-title">Recorded values</div>
                        <div className="panel-section-sub">
                            Every field on this activity, as it was entered.
                        </div>
                        <RecordFieldValues fields={fields} record={viewing} columns={2} />

                        <div className="panel-section-title" style={{ marginTop: 26 }}>
                            Evidence
                        </div>
                        {recordEvidence(fields, viewing).length === 0 ? (
                            <div className="note">
                                <Paperclip aria-hidden />
                                <div>No evidence is attached to this record.</div>
                            </div>
                        ) : (
                            recordEvidence(fields, viewing).map((file) => (
                                <div className="list-row" key={file.id}>
                                    <div className="sq-ic info" aria-hidden>
                                        <FileText />
                                    </div>
                                    <div className="lr-main">
                                        <div className="lr-title ltr">{file.originalName}</div>
                                        <div className="lr-sub">
                                            {Math.max(1, Math.round(file.sizeBytes / 1024))} KB ·{' '}
                                            {file.mimeType}
                                        </div>
                                    </div>
                                    <a
                                        className="toolbar-btn"
                                        href={file.downloadUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Open
                                    </a>
                                </div>
                            ))
                        )}
                    </>
                )}
            </SlidePanel>
        </AppLayout>
    );
}
