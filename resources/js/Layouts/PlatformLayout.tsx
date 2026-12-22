import { Link, router, usePage } from '@inertiajs/react';
import {
    Building2,
    ChevronsUpDown,
    HeartPulse,
    Inbox,
    LayoutDashboard,
    ListChecks,
    LogOut,
    MessagesSquare,
    Network,
    Plus,
    Rocket,
    ScrollText,
    UserCog,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';

import { AppHeader, type HeaderSearch } from '@/Components/app-shell/AppHeader';
import { QmsMark } from '@/Components/brand/Logo';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { useCloseOnEscape } from '@/hooks/useCloseOnEscape';
import { useFlashToasts } from '@/hooks/useFlashToasts';
import { initials } from '@/lib/initials';
import { isActiveNav } from '@/lib/nav';
import type { BreadcrumbItem, SharedProps } from '@/types';

/**
 * The rail's groups, named after the work rather than after an abstraction.
 *
 * The Console used two groups, "Overview" and "Management", which described nothing — every item in
 * a console is management. These four are the shape of the firm's day: win the client, onboard and
 * serve them, staff the engagement, and keep a record of it.
 */
type ConsoleSection = 'Clients' | 'Practice' | 'Growth' | 'Governance';

const SECTION_ORDER: ConsoleSection[] = ['Clients', 'Practice', 'Growth', 'Governance'];

interface ConsoleNavLink {
    label: string;
    href: string;
    icon: LucideIcon;
    section: ConsoleSection;
    /** Visible only to the super admin (platform staff management). */
    superAdminOnly?: boolean;
    /**
     * A planned destination, listed so the shape of the Console is visible but not yet built.
     * Rendered as inert text with a SOON chip — never a link, never focusable, and announced as
     * unavailable. A nav item that looks clickable and isn't is worse than one that isn't there.
     */
    soon?: boolean;
    /** Key into the `nav` shared prop for the neutral count shown at the end of the row. */
    tally?: 'organizations' | 'onboarding' | 'consultation' | 'leads';
}

/**
 * The home destination, kept out of the grouped list so it renders ungrouped at the top — but it
 * still has to take part in the active-item match, or `/dashboard` would light up nothing.
 */
const HOME: ConsoleNavLink = {
    label: 'Dashboard',
    href: '/dashboard',
    icon: LayoutDashboard,
    section: 'Clients',
};

const NAV: ConsoleNavLink[] = [
    {
        label: 'Organizations',
        href: '/organizations',
        icon: Building2,
        section: 'Clients',
        tally: 'organizations',
    },
    {
        label: 'Onboarding',
        href: '/onboarding',
        icon: Rocket,
        section: 'Clients',
        tally: 'onboarding',
    },
    {
        label: 'Consultation',
        href: '/consultation',
        icon: MessagesSquare,
        section: 'Clients',
        tally: 'consultation',
    },

    {
        label: 'Consultants',
        href: '/consultants',
        icon: Users,
        section: 'Practice',
        superAdminOnly: true,
    },
    {
        label: 'Coverage',
        href: '/coverage',
        icon: Network,
        section: 'Practice',
        superAdminOnly: true,
    },
    {
        label: 'Standards',
        href: '/standards',
        icon: ListChecks,
        section: 'Practice',
        superAdminOnly: true,
    },

    {
        label: 'Leads',
        href: '/leads',
        icon: Inbox,
        section: 'Growth',
        superAdminOnly: true,
        tally: 'leads',
    },

    { label: 'Activity', href: '/audit-log', icon: ScrollText, section: 'Governance' },
    {
        label: 'System health',
        href: '/system-health',
        icon: HeartPulse,
        section: 'Governance',
        superAdminOnly: true,
    },
    // NOT superAdminOnly, and not any more. Consultants are issued a one-time password by
    // CreateConsultantAction and have no other way to replace it, so restricting this entry hid
    // the fix from the only people who need it. The super-admin-only part of the page is the staff
    // roster, and that is withheld in the payload rather than by hiding the whole destination.
    { label: 'Account', href: '/settings', icon: UserCog, section: 'Governance' },
];

interface PlatformLayoutProps {
    /** Every Console page passes its own trail — the header used to hardcode one. */
    breadcrumbs?: BreadcrumbItem[];
    search?: HeaderSearch;
    children: ReactNode;
}

/**
 * The Platform Console shell (design-system.css §4). Same classes as the tenant workspace — only
 * the nav list, the brand caption and the rail CTA differ.
 *
 * `isActiveNav()` is only given the **navigable** links: a SOON entry has an href the router will
 * never visit, and letting it into the longest-prefix match could light up the wrong row.
 */
export function PlatformLayout({ breadcrumbs = [], search, children }: PlatformLayoutProps) {
    const [navOpen, setNavOpen] = useState(false);
    const { props, url } = usePage<SharedProps>();
    const platformUser = props.auth.platformUser;
    const isSuperAdmin = platformUser?.role === 'super_admin';
    const tallies = props.nav;

    const nav = NAV.filter((item) => !item.superAdminOnly || isSuperAdmin);
    // Only real destinations take part in the longest-prefix match: a SOON entry carries an href
    // the router will never visit, and letting it compete could light up the wrong row.
    const navigable = [HOME, ...nav.filter((item) => !item.soon)];

    useCloseOnEscape(navOpen, () => setNavOpen(false));
    useFlashToasts(props.flash);

    return (
        <>
            <div
                className={`sidebar-backdrop${navOpen ? ' open' : ''}`}
                onClick={() => setNavOpen(false)}
                aria-hidden
            />
            <div className="app-layout">
                <aside className={`sidebar${navOpen ? ' open' : ''}`}>
                    <div className="sidebar-header">
                        <div className="sb-logo-row">
                            <div className="sb-logo-mark">
                                <QmsMark className="size-[21px]" />
                            </div>
                            <div className="sb-logo-text">
                                <div className="facility">QMS</div>
                                <div className="system">Platform Console</div>
                            </div>
                        </div>

                        {isSuperAdmin && (
                            <Link className="new-visit-btn" href="/organizations/create">
                                <Plus aria-hidden /> New organization
                            </Link>
                        )}
                    </div>

                    <nav className="sidebar-nav" aria-label="Main">
                        <div className="nav-section">
                            <ConsoleNavItem
                                item={HOME}
                                active={isActiveNav(url, HOME.href, navigable)}
                            />
                        </div>

                        {/* A consultant's scope is invisible otherwise: the same page shows a
                            different portfolio depending on who is signed in, and nothing said so. */}
                        {!isSuperAdmin && tallies !== undefined && tallies !== null && (
                            <div className="sidebar-scope">
                                You are advising <strong>{tallies.organizations}</strong>{' '}
                                {tallies.organizations === 1 ? 'client' : 'clients'}. Every figure
                                in the Console is limited to them.
                            </div>
                        )}

                        {SECTION_ORDER.map((section) => {
                            const items = nav.filter((item) => item.section === section);
                            if (items.length === 0) {
                                return null;
                            }

                            return (
                                <div className="nav-section" key={section}>
                                    <div className="nav-section-title">{section}</div>
                                    {items.map((item) => (
                                        <ConsoleNavItem
                                            key={item.href}
                                            item={item}
                                            active={isActiveNav(url, item.href, navigable)}
                                            tally={
                                                item.tally === undefined
                                                    ? undefined
                                                    : tallies?.[item.tally]
                                            }
                                        />
                                    ))}
                                </div>
                            );
                        })}
                    </nav>

                    {platformUser && (
                        <div className="sidebar-footer">
                            <UserMenu
                                name={platformUser.name}
                                email={platformUser.email}
                                role={platformUser.roleLabel}
                            />
                        </div>
                    )}
                </aside>

                <div className="app-main">
                    <AppHeader
                        breadcrumbs={breadcrumbs}
                        home={{ label: 'Console', href: '/dashboard' }}
                        onOpenNav={() => setNavOpen(true)}
                        search={search}
                    />
                    <main className="app-content">{children}</main>
                </div>
            </div>
        </>
    );
}

function ConsoleNavItem({
    item,
    active,
    tally,
}: {
    item: ConsoleNavLink;
    active: boolean;
    tally?: number;
}) {
    const Icon: LucideIcon = item.icon;

    if (item.soon) {
        return (
            <span className="nav-item soon" aria-disabled title={`${item.label} — not built yet`}>
                <Icon className="lead" aria-hidden />
                <span>{item.label}</span>
                <span className="nav-soon">Soon</span>
            </span>
        );
    }

    return (
        <Link
            href={item.href}
            className={`nav-item${active ? ' active' : ''}`}
            aria-current={active ? 'page' : undefined}
        >
            <Icon className="lead" aria-hidden />
            <span>{item.label}</span>
            {/* A neutral tally, not `.nav-count` — that one is red and reserved for work that is
                genuinely late. "How many are there" must not look like an alarm. */}
            {tally !== undefined && tally > 0 && <span className="nav-tally">{tally}</span>}
        </Link>
    );
}

/**
 * The footer identity card, which now opens.
 *
 * It always carried a chevron implying a menu and opened nothing — a visible affordance that does
 * nothing is worse than none. Sign out moves here from the bare header icon, where it sat one
 * mis-click from the notification bell.
 *
 * Account settings now opens `/settings`, where a staff member can change their own name, email
 * and password. It was previously listed and disabled, because none of that had a route.
 */
function UserMenu({ name, email, role }: { name: string; email: string; role: string }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button type="button" className="user-card" aria-label="Account menu">
                    <span className="user-avatar" aria-hidden>
                        {initials(name)}
                    </span>
                    <span className="user-info-text">
                        <span className="uname">{name}</span>
                        <span className="uemail">{role}</span>
                    </span>
                    <ChevronsUpDown className="user-chev" aria-hidden />
                </button>
            </DropdownMenuTrigger>

            <DropdownMenuContent className="user-menu" align="start" side="top" sideOffset={8}>
                <div className="user-menu-head">
                    <div className="n">{name}</div>
                    <div className="e">{email}</div>
                </div>

                <Link href="/settings" className="user-menu-item">
                    <UserCog aria-hidden />
                    Account settings
                </Link>

                <button
                    type="button"
                    className="user-menu-item danger"
                    onClick={() => router.post('/logout')}
                >
                    <LogOut aria-hidden />
                    Sign out
                </button>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
