import { describe, expect, it } from 'vitest';

import { isActiveNav, tenantNav } from '@/lib/nav';
import type { RoleSlug, TenantUser } from '@/types';

function user(role: RoleSlug, permissions: string[], isAdmin = false): TenantUser {
    return {
        id: 1,
        name: 'Test',
        email: 'test@example.com',
        role,
        roleLabel: role,
        isAdmin,
        permissions,
        departmentIds: [],
    };
}

const labels = (u: TenantUser) => tenantNav(u).map((item) => item.label);

describe('tenantNav (role-adaptive sidebar)', () => {
    it('admin sees everything', () => {
        // Order follows the rail sections: Overview → Operations → Insights → Administration.
        expect(labels(user('admin', [], true))).toEqual([
            'Dashboard',
            'Data Entry',
            'Findings',
            'Tasks',
            'Consultation',
            'Dashboards',
            'Reports',
            'Structure',
            'Analytics',
            'Users',
            'Departments',
            'Audit Log',
            'Setup',
        ]);
    });

    it('viewer sees Dashboard + Findings + Dashboards + Reports only (no add → no Data Entry)', () => {
        expect(labels(user('viewer', ['view', 'view_dashboard']))).toEqual([
            'Dashboard',
            'Findings',
            'Dashboards',
            'Reports',
        ]);
    });

    it('contributor sees Dashboard + Data Entry + Findings + Tasks (has add + view, no view_dashboard)', () => {
        expect(labels(user('contributor', ['view', 'add', 'edit_own', 'upload_evidence']))).toEqual([
            'Dashboard',
            'Data Entry',
            'Findings',
            'Tasks',
        ]);
    });

    it('manager sees Dashboard + Data Entry + Findings + Tasks + Consultation + Dashboards + Reports but not admin settings', () => {
        const manager = user('manager', [
            'view',
            'add',
            'edit',
            'edit_own',
            'upload_evidence',
            'approve',
            'close',
            'view_dashboard',
        ]);
        expect(labels(manager)).toEqual([
            'Dashboard',
            'Data Entry',
            'Findings',
            'Tasks',
            'Consultation',
            'Dashboards',
            'Reports',
        ]);
    });
});

describe('isActiveNav (which rail item lights up)', () => {
    const NAV = [
        { href: '/dashboard' },
        { href: '/dashboards' },
        { href: '/findings' },
        { href: '/settings/users' },
        { href: '/settings/structure' },
    ];

    it('marks an exact path active', () => {
        expect(isActiveNav('/findings', '/findings', NAV)).toBe(true);
    });

    it('marks a child path active on its parent', () => {
        expect(isActiveNav('/findings/42', '/findings', NAV)).toBe(true);
    });

    it('keeps sibling prefixes apart — only the longest match wins', () => {
        // `url.startsWith(href)` lights up BOTH of these on /dashboards.
        expect(isActiveNav('/dashboards', '/dashboards', NAV)).toBe(true);
        expect(isActiveNav('/dashboards', '/dashboard', NAV)).toBe(false);

        expect(isActiveNav('/dashboard', '/dashboard', NAV)).toBe(true);
        expect(isActiveNav('/dashboard', '/dashboards', NAV)).toBe(false);
    });

    it('does not match on a partial segment', () => {
        expect(isActiveNav('/findings-archive', '/findings', NAV)).toBe(false);
    });

    it('ignores the query string and hash', () => {
        expect(isActiveNav('/findings?status=open', '/findings', NAV)).toBe(true);
        expect(isActiveNav('/dashboards?id=3', '/dashboard', NAV)).toBe(false);
    });

    it('highlights nothing on a path no item owns', () => {
        expect(NAV.every((item) => !isActiveNav('/profile', item.href, NAV))).toBe(true);
    });
});
