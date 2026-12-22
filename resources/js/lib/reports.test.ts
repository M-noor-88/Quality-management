import { describe, expect, it } from 'vitest';

import { hasActiveFilters, reportExportUrl, reportQuery } from '@/lib/reports';

describe('reportQuery', () => {
    it('maps set filters to snake_case params and drops empties', () => {
        expect(
            reportQuery({
                from: '2026-01-01',
                to: '2026-03-31',
                departmentId: 4,
                managementSystemId: 9,
                status: 'closed',
            }),
        ).toEqual({
            from: '2026-01-01',
            to: '2026-03-31',
            department_id: '4',
            management_system_id: '9',
            status: 'closed',
        });
    });

    it('omits null/undefined filters', () => {
        expect(reportQuery({ from: '2026-01-01', departmentId: null, status: null })).toEqual({
            from: '2026-01-01',
        });
    });
});

describe('reportExportUrl', () => {
    it('builds an export URL carrying the format and the active filters', () => {
        const url = reportExportUrl('findings_register', 'pdf', {
            status: 'open',
            departmentId: 2,
        });

        expect(url).toBe('/reports/findings_register/export?format=pdf&department_id=2&status=open');
    });

    it('builds a bare URL when no filters are set', () => {
        expect(reportExportUrl('capa_log', 'csv', {})).toBe('/reports/capa_log/export?format=csv');
    });
});

describe('hasActiveFilters', () => {
    it('is false when nothing is set', () => {
        expect(hasActiveFilters({})).toBe(false);
    });

    it('is true when any filter is set', () => {
        expect(hasActiveFilters({ status: 'open' })).toBe(true);
        expect(hasActiveFilters({ departmentId: 3 })).toBe(true);
    });
});
