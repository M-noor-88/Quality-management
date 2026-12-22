import { zodResolver } from '@hookform/resolvers/zod';
import { Save } from 'lucide-react';
import { useMemo } from 'react';
import { Controller, useForm, type Resolver } from 'react-hook-form';

import { EvidenceUpload } from '@/Components/forms/EvidenceUpload';
import { FieldInput } from '@/Components/forms/FieldInput';
import { buildSchema, defaultValues, type DataEntryFormValues } from '@/lib/dynamicForm';
import type { ActivityRecordNode, FieldNode } from '@/types';

interface DynamicFormRendererProps {
    fields: FieldNode[];
    defaultPeriod: string;
    record?: ActivityRecordNode | null;
    canUploadEvidence: boolean;
    processing: boolean;
    serverErrors: Record<string, string>;
    submitLabel: string;
    onSubmit: (values: DataEntryFormValues) => void;
    onCancel?: () => void;
}

/** A field wide enough to want the whole row: anything carrying an upload control. */
function isWide(field: FieldNode): boolean {
    return field.type === 'file' || field.requiresEvidence;
}

/**
 * Renders an activity's data-entry form from its field config, in the design system's two-column
 * `.form-row` grid (one column under 700px). react-hook-form drives state and client validation
 * through a zod schema built from the same rules the server enforces; each control comes from the
 * shared `FieldInput` factory, and `EvidenceUpload` handles file / evidence fields. Server-side
 * errors are merged in and win.
 *
 * The grid is what makes this work for any activity: a five-field form and a forty-field form get
 * the same treatment, and fields that carry an upload take the full row so the drop zone has room.
 */
export function DynamicFormRenderer({
    fields,
    defaultPeriod,
    record = null,
    canUploadEvidence,
    processing,
    serverErrors,
    submitLabel,
    onSubmit,
    onCancel,
}: DynamicFormRendererProps) {
    const schema = useMemo(() => buildSchema(fields), [fields]);

    const {
        control,
        handleSubmit,
        formState: { errors },
    } = useForm<DataEntryFormValues>({
        resolver: zodResolver(schema) as Resolver<DataEntryFormValues>,
        defaultValues: defaultValues(fields, defaultPeriod, record),
    });

    const valueErrors = (errors.values ?? {}) as unknown as Record<
        string,
        { message?: string } | undefined
    >;
    const evidenceErrors = (errors.evidence ?? {}) as unknown as Record<
        string,
        { message?: string } | undefined
    >;
    const periodError = serverErrors['period_date'] ?? errors.period_date?.message;

    return (
        <form onSubmit={handleSubmit(onSubmit)} noValidate>
            <div className="form-row" style={{ marginBottom: 0 }}>
                <div className="form-field">
                    <label htmlFor="period_date">
                        Period date <span className="req">*</span>
                    </label>
                    <Controller
                        control={control}
                        name="period_date"
                        render={({ field }) => (
                            <input
                                id="period_date"
                                type="date"
                                className={`form-input${periodError ? ' error' : ''}`}
                                value={field.value}
                                onChange={field.onChange}
                                aria-invalid={Boolean(periodError)}
                            />
                        )}
                    />
                    {periodError ? (
                        <div className="field-error">{periodError}</div>
                    ) : (
                        <div className="field-hint">
                            The date this reading belongs to — not necessarily today.
                        </div>
                    )}
                </div>

                {fields.map((entry) => {
                    const tech = entry.technicalName;
                    const fieldId = `field-${entry.id}`;
                    const valueError = serverErrors[`values.${tech}`] ?? valueErrors[tech]?.message;
                    const evidenceError =
                        serverErrors[`evidence.${tech}`] ?? evidenceErrors[tech]?.message;
                    const attached = record?.values[tech]?.evidence[0] ?? null;

                    if (entry.type === 'file') {
                        return (
                            <div
                                key={entry.id}
                                className="form-field"
                                style={{ gridColumn: '1 / -1' }}
                            >
                                <label htmlFor={fieldId}>
                                    {entry.name}
                                    {entry.isRequired && <span className="req">*</span>}
                                </label>
                                <Controller
                                    control={control}
                                    name={`evidence.${tech}`}
                                    render={({ field }) => (
                                        <EvidenceUpload
                                            value={field.value ?? null}
                                            onChange={field.onChange}
                                            initial={attached}
                                            disabled={!canUploadEvidence}
                                            error={evidenceError}
                                        />
                                    )}
                                />
                            </div>
                        );
                    }

                    return (
                        <div
                            key={entry.id}
                            className="form-field"
                            style={isWide(entry) ? { gridColumn: '1 / -1' } : undefined}
                        >
                            <label htmlFor={fieldId}>
                                {entry.name}
                                {entry.isRequired && <span className="req">*</span>}
                            </label>
                            <Controller
                                control={control}
                                name={`values.${tech}`}
                                render={({ field }) => (
                                    <FieldInput
                                        id={fieldId}
                                        type={entry.type}
                                        value={field.value ?? null}
                                        onChange={field.onChange}
                                        rules={entry.validationRules}
                                        required={entry.isRequired}
                                        invalid={Boolean(valueError)}
                                    />
                                )}
                            />
                            {valueError && <div className="field-error">{valueError}</div>}

                            {entry.requiresEvidence && (
                                <>
                                    <div className="field-hint" style={{ marginBottom: 8 }}>
                                        This field needs supporting evidence attached.
                                    </div>
                                    <Controller
                                        control={control}
                                        name={`evidence.${tech}`}
                                        render={({ field }) => (
                                            <EvidenceUpload
                                                value={field.value ?? null}
                                                onChange={field.onChange}
                                                initial={attached}
                                                disabled={!canUploadEvidence}
                                                error={evidenceError}
                                            />
                                        )}
                                    />
                                </>
                            )}
                        </div>
                    );
                })}
            </div>

            <div style={{ display: 'flex', gap: 10, marginTop: 20 }}>
                <button
                    type="submit"
                    className="btn-add"
                    style={{ flex: 1, justifyContent: 'center' }}
                    disabled={processing}
                >
                    <Save aria-hidden />
                    {submitLabel}
                </button>
                {onCancel && (
                    <button type="button" className="btn-secondary" onClick={onCancel}>
                        Cancel
                    </button>
                )}
            </div>
        </form>
    );
}
