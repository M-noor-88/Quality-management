import { FileText } from 'lucide-react';
import { type ReactNode } from 'react';

import type { ActivityRecordNode, FieldNode, FieldValueNode } from '@/types';

/** Field types whose value is data, and so belongs in the tabular mono face. */
const MONO_TYPES = new Set(['number', 'percentage', 'date']);

interface RecordFieldValuesProps {
    fields: FieldNode[];
    record: ActivityRecordNode;
    /** Columns in the `.info-grid`. Two reads better inside the narrow detail panel. */
    columns?: number;
}

/**
 * The read-only value list for one activity record, rendered as the design system's
 * `.info-grid` — an uppercase mono label over its value, one cell per field.
 *
 * This is why the screen copes with an activity of five fields and one of forty without any
 * per-activity layout: the grid reflows, and nothing here assumes a fixed set of fields.
 * Evidence resolves to a signed download link. Shared by the data-entry history panel and the
 * consultant's read-only browser, so both render entered data identically.
 */
export function RecordFieldValues({ fields, record, columns = 3 }: RecordFieldValuesProps) {
    return (
        <div
            className="info-grid"
            style={{ gridTemplateColumns: `repeat(${columns}, minmax(0,1fr))` }}
        >
            {fields.map((field) => (
                <div className="info-item" key={field.id}>
                    <div className="il">{field.name}</div>
                    <div className={`iv${MONO_TYPES.has(field.type) ? ' mono' : ''}`}>
                        <FieldDisplay field={field} value={record.values[field.technicalName]} />
                    </div>
                </div>
            ))}
        </div>
    );
}

function FieldDisplay({ field, value }: { field: FieldNode; value?: FieldValueNode }): ReactNode {
    const evidence = value?.evidence ?? [];

    if (field.type === 'file' || evidence.length > 0) {
        if (evidence.length === 0) {
            return <span style={{ color: 'var(--muted)' }}>—</span>;
        }

        return (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 4 }}>
                {field.type !== 'file' && scalarNode(field, value)}
                {evidence.map((file) => (
                    <a
                        key={file.id}
                        href={file.downloadUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: 5,
                            fontSize: 11.5,
                            fontWeight: 600,
                            color: 'var(--primary)',
                        }}
                    >
                        <FileText width={13} height={13} aria-hidden />
                        <span className="ltr">{file.originalName}</span>
                    </a>
                ))}
            </div>
        );
    }

    return scalarNode(field, value);
}

function scalarNode(field: FieldNode, value?: FieldValueNode): ReactNode {
    const scalar = value?.value;

    if (scalar === null || scalar === undefined || scalar === '') {
        return <span style={{ color: 'var(--muted)' }}>—</span>;
    }
    if (field.type === 'boolean') {
        return scalar === true ? 'Yes' : 'No';
    }
    if (field.type === 'percentage') {
        return `${scalar}%`;
    }

    return String(scalar);
}
