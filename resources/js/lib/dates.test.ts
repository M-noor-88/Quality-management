import { describe, expect, it } from 'vitest';

import { formatDate, formatDateTime, today } from '@/lib/dates';

describe('formatDate', () => {
    it('passes a date-only payload straight through', () => {
        // A due date or reporting period is a calendar date. Round-tripping it through `new Date`
        // would read UTC midnight with local getters and land a day early west of Greenwich.
        expect(formatDate('2026-08-01')).toBe('2026-08-01');
        expect(formatDate('2026-01-31')).toBe('2026-01-31');
    });

    it('renders an instant in the reader’s own timezone', () => {
        // Built locally then serialised, so the assertion holds wherever the suite runs.
        const local = new Date(2026, 7, 16, 14, 5, 0);
        expect(formatDate(local.toISOString())).toBe('2026-08-16');
    });

    it('renders an em dash for anything missing or unparseable', () => {
        expect(formatDate(null)).toBe('—');
        expect(formatDate(undefined)).toBe('—');
        expect(formatDate('')).toBe('—');
        expect(formatDate('not a date')).toBe('—');
    });
});

describe('formatDateTime', () => {
    it('renders date and time to the minute', () => {
        const local = new Date(2026, 7, 16, 9, 5, 30);
        expect(formatDateTime(local.toISOString())).toBe('2026-08-16 09:05');
    });

    it('renders an em dash for anything missing', () => {
        expect(formatDateTime(null)).toBe('—');
        expect(formatDateTime('nope')).toBe('—');
    });
});

describe('today', () => {
    it('is a sortable calendar date', () => {
        expect(today()).toMatch(/^\d{4}-\d{2}-\d{2}$/);
    });
});
