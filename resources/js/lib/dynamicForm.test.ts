import { describe, expect, it } from 'vitest';

import { buildSchema, defaultValues } from './dynamicForm';
import type { FieldNode, FieldType } from '@/types';

function field(
    overrides: Partial<FieldNode> & { type: FieldType; technicalName: string },
): FieldNode {
    return {
        id: 1,
        activityId: 1,
        name: overrides.technicalName,
        isRequired: false,
        requiresEvidence: false,
        showInDashboard: false,
        showInReport: false,
        validationRules: {},
        hasValues: false,
        sortOrder: 0,
        ...overrides,
    };
}

const count = field({
    technicalName: 'count',
    type: 'number',
    isRequired: true,
    validationRules: { min: 0, max: 100 },
});
const note = field({ technicalName: 'note', type: 'text' });
const doc = field({ technicalName: 'doc', type: 'file', isRequired: true });

describe('buildSchema', () => {
    it('accepts values within range', () => {
        const result = buildSchema([count, note]).safeParse({
            period_date: '2026-05-01',
            values: { count: 5, note: 'hi' },
            evidence: {},
        });
        expect(result.success).toBe(true);
    });

    it('rejects an out-of-range number', () => {
        const result = buildSchema([count]).safeParse({
            period_date: '2026-05-01',
            values: { count: 150 },
            evidence: {},
        });
        expect(result.success).toBe(false);
    });

    it('rejects a missing required value', () => {
        const result = buildSchema([count]).safeParse({
            period_date: '2026-05-01',
            values: { count: null },
            evidence: {},
        });
        expect(result.success).toBe(false);
    });

    it('requires an evidence id for a required file field', () => {
        expect(
            buildSchema([doc]).safeParse({
                period_date: '2026-05-01',
                values: {},
                evidence: { doc: 7 },
            }).success,
        ).toBe(true);
        expect(
            buildSchema([doc]).safeParse({
                period_date: '2026-05-01',
                values: {},
                evidence: { doc: null },
            }).success,
        ).toBe(false);
    });

    it('requires a period date', () => {
        const result = buildSchema([note]).safeParse({
            period_date: '',
            values: { note: '' },
            evidence: {},
        });
        expect(result.success).toBe(false);
    });
});

describe('defaultValues', () => {
    it('seeds each field with its type default and the given period', () => {
        const boolean = field({ technicalName: 'ok', type: 'boolean' });
        const result = defaultValues([count, note, boolean, doc], '2026-06-03');

        expect(result.period_date).toBe('2026-06-03');
        expect(result.values).toEqual({ count: null, note: '', ok: false });
        expect(result.evidence).toEqual({ doc: null });
    });

    it('seeds from an existing record when editing', () => {
        const result = defaultValues([count, doc], '2026-06-03', {
            id: 9,
            activityId: 1,
            periodDate: '2026-04-01',
            status: 'submitted',
            createdBy: 1,
            createdByName: 'A',
            createdAt: null,
            values: {
                count: { fieldId: 1, value: 42, numericValue: 42, evidence: [] },
                doc: {
                    fieldId: 2,
                    value: 5,
                    numericValue: null,
                    evidence: [
                        {
                            id: 5,
                            originalName: 'a.pdf',
                            mimeType: 'application/pdf',
                            sizeBytes: 10,
                            isImage: false,
                            downloadUrl: '/x',
                        },
                    ],
                },
            },
        });

        expect(result.period_date).toBe('2026-04-01');
        expect(result.values.count).toBe(42);
        expect(result.evidence.doc).toBe(5);
    });
});
