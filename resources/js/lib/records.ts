import type { ActivityRecordNode, EvidenceNode, FieldNode, RecordFilterValues } from '@/types';

/**
 * The active record-history filters as URL query params (snake_case, drops empties) — the same shape
 * the server's RecordFilters DTO reads. Shared by the data-entry filter bar and the consultant's
 * read-only records browser (Inertia GET), so the history list always reflects the chosen filters.
 */
export function recordQuery(filters: RecordFilterValues): Record<string, string> {
    const params: Record<string, string> = {};
    if (filters.from) params.from = filters.from;
    if (filters.to) params.to = filters.to;
    if (filters.createdById) params.created_by = String(filters.createdById);
    if (filters.status) params.status = filters.status;

    return params;
}

/** True when any record filter is set (drives the "Clear" affordance). */
export function hasActiveRecordFilters(filters: RecordFilterValues): boolean {
    return Boolean(filters.from || filters.to || filters.createdById || filters.status);
}

const EM_DASH = '—';

/**
 * One stored field value as display text — the same resolution `RecordFieldValues` renders, in a
 * plain string so a history row can summarise a record without knowing which fields it has.
 */
export function fieldValueText(field: FieldNode, record: ActivityRecordNode): string {
    const entry = record.values[field.technicalName];

    if (field.type === 'file') {
        return entry?.evidence[0]?.originalName ?? EM_DASH;
    }

    const scalar = entry?.value;
    if (scalar === null || scalar === undefined || scalar === '') {
        return EM_DASH;
    }
    if (field.type === 'boolean') {
        return scalar === true ? 'Yes' : 'No';
    }
    if (field.type === 'percentage') {
        return `${scalar}%`;
    }

    return String(scalar);
}

/**
 * The fields that best summarise a record in one line. An org marks the fields that matter with
 * `showInReport` / `showInDashboard` when it builds the activity, so the summary follows the
 * org's own judgement rather than field order; with nothing marked it falls back to the first
 * couple of fields.
 */
export function summaryFields(fields: FieldNode[], limit = 2): FieldNode[] {
    const readable = fields.filter((field) => field.type !== 'file');
    const marked = readable.filter((field) => field.showInReport || field.showInDashboard);

    return (marked.length > 0 ? marked : readable).slice(0, limit);
}

/** How many of the activity's fields this record actually carries a value for. */
export function filledFieldCount(fields: FieldNode[], record: ActivityRecordNode): number {
    return fields.filter((field) => {
        const entry = record.values[field.technicalName];

        return entry !== undefined && (entry.evidence.length > 0 || (entry.value !== null && entry.value !== ''));
    }).length;
}

/** Every evidence file attached anywhere on a record, in field order. */
export function recordEvidence(fields: FieldNode[], record: ActivityRecordNode): EvidenceNode[] {
    return fields.flatMap((field) => record.values[field.technicalName]?.evidence ?? []);
}
