import {
    Building2,
    ChartColumnBig,
    ClipboardList,
    FileBarChart,
    LayoutDashboard,
    LayoutGrid,
    ListChecks,
    MessagesSquare,
    ScrollText,
    TriangleAlert,
    Users,
    Wand2,
    Workflow,
    type LucideIcon,
} from 'lucide-react';

import type { TenantUser } from '@/types';

/** The rail's grouping headers, in the order they appear. */
export type NavSection = 'Overview' | 'Operations' | 'Insights' | 'Administration';

export const TENANT_SECTION_ORDER: NavSection[] = ['Overview', 'Operations', 'Insights', 'Administration'];

export interface NavLink {
    label: string;
    href: string;
    icon: LucideIcon;
    /** The grouping header this link sits under in the rail (absent → ungrouped). */
    section?: NavSection;
}

interface GatedNavLink extends NavLink {
    section: NavSection;
    /** Visible only to admins. */
    requireAdmin?: boolean;
    /** Visible to admins or holders of this permission. */
    requirePermission?: string;
}

/**
 * The tenant app navigation, gated by role + permission and grouped into rail sections
 * (Overview / Operations / Insights / Administration). Server-side RBAC is the real
 * control (R-4); this only hides links the user can't use.
 */
const TENANT_NAV: GatedNavLink[] = [
    { label: 'Dashboard', href: '/dashboard', icon: LayoutDashboard, section: 'Overview' },
    { label: 'Data Entry', href: '/data-entry', icon: ClipboardList, section: 'Operations', requirePermission: 'add' },
    { label: 'Findings', href: '/findings', icon: TriangleAlert, section: 'Operations', requirePermission: 'view' },
    { label: 'Tasks', href: '/tasks', icon: ListChecks, section: 'Operations', requirePermission: 'add' },
    { label: 'Consultation', href: '/settings/consultation', icon: MessagesSquare, section: 'Operations', requirePermission: 'close' },
    { label: 'Dashboards', href: '/dashboards', icon: LayoutGrid, section: 'Insights', requirePermission: 'view_dashboard' },
    { label: 'Reports', href: '/reports', icon: FileBarChart, section: 'Insights', requirePermission: 'view_dashboard' },
    { label: 'Structure', href: '/settings/structure', icon: Workflow, section: 'Administration', requireAdmin: true },
    { label: 'Analytics', href: '/settings/analytics', icon: ChartColumnBig, section: 'Administration', requireAdmin: true },
    { label: 'Users', href: '/settings/users', icon: Users, section: 'Administration', requireAdmin: true },
    { label: 'Departments', href: '/settings/departments', icon: Building2, section: 'Administration', requireAdmin: true },
    { label: 'Audit Log', href: '/settings/audit', icon: ScrollText, section: 'Administration', requireAdmin: true },
    { label: 'Setup', href: '/setup', icon: Wand2, section: 'Administration', requireAdmin: true },
];

/** The nav links a tenant user may see, in order — each carrying its rail section. */
export function tenantNav(user: TenantUser): NavLink[] {
    return TENANT_NAV.filter((item) => {
        if (item.requireAdmin) {
            return user.isAdmin;
        }
        if (item.requirePermission) {
            return user.isAdmin || user.permissions.includes(item.requirePermission);
        }

        return true;
    }).map(({ label, href, icon, section }) => ({ label, href, icon, section }));
}

/**
 * Whether `href` is the nav item to highlight for the current `url`.
 *
 * A plain `url.startsWith(href)` lights up every item whose href is a prefix of the
 * current path — on `/dashboards` that highlights both "Dashboard" and "Dashboards",
 * and on `/settings/users` both "Structure" and "Users" if their hrefs nest. Matching
 * on a segment boundary and then keeping only the LONGEST match leaves exactly one
 * item active, which is what the design's solid primary pill assumes.
 */
export function isActiveNav(
    url: string,
    href: string,
    all: readonly { href: string }[],
): boolean {
    const path = url.split(/[?#]/)[0];
    const matches = all
        .map((item) => item.href)
        .filter((candidate) => path === candidate || path.startsWith(`${candidate}/`));

    if (matches.length === 0) {
        return false;
    }

    return matches.reduce((best, candidate) => (candidate.length > best.length ? candidate : best)) === href;
}
