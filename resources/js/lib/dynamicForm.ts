import { z } from 'zod';

import type { ActivityRecordNode, FieldNode, FieldType, FieldValue } from '@/types';

/** The shape the data-entry form (and its zod schema) operate on. */
export interface DataEntryFormValues {
    period_date: string;
    values: Record<string, FieldValue>;
    evidence: Record<string, number | null>;
}

/** A field needs an evidence control if it IS a file, or it asks for supporting evidence. */
export function needsEvidence(field: FieldNode): boolean {
    return field.type === 'file' || field.requiresEvidence;
}

/** The empty value for a non-file field type (matches what FieldInput emits when blank). */
function emptyValue(type: FieldType): FieldValue {
    switch (type) {
        case 'boolean':
            return false;
        case 'text':
            return '';
        default:
            return null;
    }
}

/** The zod rule for one non-file field's value, derived from its stored config. */
function valueSchema(field: FieldNode): z.ZodTypeAny {
    const { validationRules: rules, isRequired } = field;

    switch (field.type) {
        case 'number':
        case 'percentage': {
            const min = rules.min ?? (field.type === 'percentage' ? 0 : undefined);
            const max = rules.max ?? (field.type === 'percentage' ? 100 : undefined);
            let schema = z.number({ invalid_type_error: 'Enter a number' });
            if (min !== undefined) schema = schema.min(min, `Must be ≥ ${min}`);
            if (max !== undefined) schema = schema.max(max, `Must be ≤ ${max}`);
            return isRequired ? schema : schema.nullable();
        }
        case 'text':
            return isRequired ? z.string().trim().min(1, 'This field is required') : z.string();
        case 'date':
            return isRequired ? z.string().min(1, 'Pick a date') : z.string().nullable();
        case 'dropdown':
            return isRequired ? z.string().min(1, 'Select an option') : z.string().nullable();
        case 'boolean':
            return z.boolean();
        default:
            return z.any();
    }
}

/**
 * Build the zod schema for an activity's data-entry form from its fields. This is a UX layer —
 * the server's FieldValidationBuilder remains the authority — but it mirrors the same rules so
 * users get immediate, per-field feedback.
 */
export function buildSchema(fields: FieldNode[]): z.ZodType<DataEntryFormValues> {
    const valueShape: Record<string, z.ZodTypeAny> = {};
    const evidenceShape: Record<string, z.ZodTypeAny> = {};

    for (const field of fields) {
        if (field.type === 'file') {
            evidenceShape[field.technicalName] = field.isRequired
                ? z
                      .number({
                          required_error: 'Attach a file',
                          invalid_type_error: 'Attach a file',
                      })
                      .int()
                : z.number().int().nullable();
        } else {
            valueShape[field.technicalName] = valueSchema(field);
            if (field.requiresEvidence) {
                evidenceShape[field.technicalName] = z.number().int().nullable();
            }
        }
    }

    return z.object({
        period_date: z.string().min(1, 'Pick a period date'),
        values: z.object(valueShape),
        evidence: z.object(evidenceShape),
    }) as unknown as z.ZodType<DataEntryFormValues>;
}

/**
 * Seed the form: today's period (or the record being edited), each value from the record or its
 * type default, and each evidence slot from the record's currently-attached file.
 */
export function defaultValues(
    fields: FieldNode[],
    defaultPeriod: string,
    record: ActivityRecordNode | null = null,
): DataEntryFormValues {
    const values: Record<string, FieldValue> = {};
    const evidence: Record<string, number | null> = {};

    for (const field of fields) {
        const stored = record?.values[field.technicalName] ?? null;

        if (field.type !== 'file') {
            values[field.technicalName] = stored ? stored.value : emptyValue(field.type);
        }
        if (needsEvidence(field)) {
            evidence[field.technicalName] = stored?.evidence[0]?.id ?? null;
        }
    }

    return {
        period_date: record?.periodDate ?? defaultPeriod,
        values,
        evidence,
    };
}
