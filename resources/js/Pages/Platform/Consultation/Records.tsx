import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Database, FileSearch, Info, LayoutList, SearchX } from 'lucide-react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { RecordFieldValues } from '@/Components/forms/RecordFieldValues';
import { RecordFilterBar } from '@/Components/forms/RecordFilterBar';
import { OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate } from '@/lib/dates';
import { hasActiveRecordFilters } from '@/lib/records';
import type {
    ActivityRecordNode,
    ConsultationActivityOption,
    ConsultationOrg,
    FieldNode,
    RecordFilterOptions,
    RecordFilterValues,
} from '@/types';

interface RecordsProps {
    organization: ConsultationOrg;
    activities: ConsultationActivityOption[];
    selectedActivityId: number | null;
    fields: FieldNode[];
    records: ActivityRecordNode[];
    filters: RecordFilterValues;
    filterOptions: RecordFilterOptions;
}

/**
 * The consultant's read-only data browser (archetype B — no Console mockup exists, so it takes
 * its shape from `designs/22_data_entry_record.html`'s history panel).
 *
 * Pick one of the client's activities and read its entered records with the same period,
 * contributor and status filters the organization uses on its own screen. Nothing here mutates:
 * the controller exposes no write, and the client open on the workspace already carries the audit.
 */
export default function Records({
    organization,
    activities,
    selectedActivityId,
    fields,
    records,
    filters,
    filterOptions,
}: RecordsProps) {
    const filtersActive = hasActiveRecordFilters(filters);
    const selected = activities.find((activity) => activity.id === selectedActivityId) ?? null;

    function selectActivity(id: number) {
        router.get(
            `/consultation/${organization.slug}/records`,
            { activity: id },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return (
        <PlatformLayout
            breadcrumbs={[
                { label: 'Consultation', href: '/consultation' },
                { label: organization.name, href: `/consultation/${organization.slug}` },
                { label: 'Data records' },
            ]}
        >
            <Head title={`Data records · ${organization.name}`} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Data records</div>
                    <div className="page-subtitle">
                        The data {organization.name} has entered against its activities — the numbers
                        behind its findings and dashboards.
                    </div>
                </div>
                <div className="page-actions">
                    <OrgStatusBadge status={organization.status} />
                    <span className="status-pill st-info">
                        <span className="dot" aria-hidden />
                        Read only
                    </span>
                    <Link className="toolbar-btn" href={`/consultation/${organization.slug}`}>
                        <ArrowLeft aria-hidden /> Back to client
                    </Link>
                </div>
            </div>

            {activities.length === 0 ? (
                <EmptyPanel
                    icon={LayoutList}
                    title="No activities defined"
                    description="This client has not built any activities to record data against yet — that happens in its setup wizard, under Processes and Activities."
                />
            ) : (
                <>
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <LayoutList />
                                    </span>
                                    Activity
                                </div>
                                <div className="subtitle">
                                    {selected === null
                                        ? 'Choose which activity’s records to read'
                                        : selected.context || 'Not placed under a process yet'}
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="form-field" style={{ maxWidth: 560 }}>
                                <label htmlFor="record-activity">
                                    Reading records for ({activities.length} available)
                                </label>
                                <select
                                    id="record-activity"
                                    className="form-select"
                                    value={selectedActivityId ?? ''}
                                    onChange={(e) => selectActivity(Number(e.target.value))}
                                >
                                    {activities.map((activity) => (
                                        <option key={activity.id} value={activity.id}>
                                            {activity.context
                                                ? `${activity.context} › ${activity.name}`
                                                : activity.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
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
                                    {records.length} record{records.length === 1 ? '' : 's'}
                                    {filtersActive ? ' matching the current filters' : ' entered so far'}
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            {(records.length > 0 || filtersActive) && (
                                <div style={{ marginBottom: 16 }}>
                                    <RecordFilterBar
                                        action={`/consultation/${organization.slug}/records`}
                                        options={filterOptions}
                                        filters={filters}
                                        extraQuery={
                                            selectedActivityId !== null
                                                ? { activity: String(selectedActivityId) }
                                                : undefined
                                        }
                                        only={['records', 'filters']}
                                    />
                                </div>
                            )}

                            {records.length === 0 ? (
                                <EmptyPanel
                                    inset
                                    icon={filtersActive ? SearchX : FileSearch}
                                    title={
                                        filtersActive
                                            ? 'No record matches these filters'
                                            : 'Nothing entered yet'
                                    }
                                    description={
                                        filtersActive
                                            ? 'Widen the period, or clear the contributor and status filters.'
                                            : 'This activity has no records. Its schedule may not have come round yet, or the client may be behind on entry.'
                                    }
                                />
                            ) : (
                                records.map((record) => (
                                    <div
                                        className="list-row"
                                        style={{ alignItems: 'flex-start' }}
                                        key={record.id}
                                    >
                                        <div className="sq-ic info" aria-hidden>
                                            <Database />
                                        </div>
                                        <div className="lr-main">
                                            <div className="lr-title mono">
                                                {formatDate(record.periodDate)}
                                            </div>
                                            <div className="lr-sub">
                                                Entered by {record.createdByName ?? 'an unknown user'}
                                                {record.createdAt !== null &&
                                                    ` · ${formatDate(record.createdAt)}`}
                                            </div>
                                            <div style={{ marginTop: 10 }}>
                                                <RecordFieldValues fields={fields} record={record} />
                                            </div>
                                        </div>
                                        <span
                                            className={`status-pill ${record.status === 'submitted' ? 'st-active' : 'st-inactive'}`}
                                        >
                                            <span className="dot" aria-hidden />
                                            {record.status === 'submitted' ? 'Submitted' : 'Draft'}
                                        </span>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    <div className="note info">
                        <Info aria-hidden />
                        <div>
                            This is the client’s own data, shown exactly as their team entered it. Nothing
                            on this page can change it — to raise a concern, leave a recommendation on the
                            client’s Consultation page or comment on the relevant finding.
                        </div>
                    </div>
                </>
            )}
        </PlatformLayout>
    );
}
