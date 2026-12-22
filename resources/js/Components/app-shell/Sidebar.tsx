import { Link, usePage } from '@inertiajs/react';
import { ChevronsUpDown, Palette, Plus, type LucideIcon } from 'lucide-react';

import { QmsMark } from '@/Components/brand/Logo';
import { initials } from '@/lib/initials';
import {
    isActiveNav,
    tenantNav,
    TENANT_SECTION_ORDER,
    type NavLink,
    type NavSection,
} from '@/lib/nav';
import type { SharedProps } from '@/types';

// Shown on the central domain (e.g. /_styleguide) where there is no tenant user.
const CENTRAL_NAV: NavLink[] = [{ label: 'Style Guide', href: '/_styleguide', icon: Palette }];

/**
 * The tenant workspace rail (design-system.css §4). A light `--card` surface, 278px,
 * sticky full height: brand block + primary CTA, grouped nav, user card pinned to the
 * footer. Below 1024px it becomes a drawer — `open` slides it in.
 *
 * There is no collapse state any more; the rail is either the full 278px or the drawer.
 */
export function Sidebar({ open = false }: { open?: boolean }) {
    const { props, url } = usePage<SharedProps>();
    const user = props.auth.user;
    const tenant = props.tenant;

    const items = user ? tenantNav(user) : CENTRAL_NAV;
    const canEnterData = items.some((item) => item.href === '/data-entry');

    return (
        <aside className={`sidebar${open ? ' open' : ''}`} id="appSidebar">
            <div className="sidebar-header">
                <div className="sb-logo-row">
                    <div className="sb-logo-mark">
                        <QmsMark className="size-[21px]" />
                    </div>
                    <div className="sb-logo-text">
                        <div className="facility">{tenant?.name ?? 'QMS'}</div>
                        <div className="system">Quality workspace</div>
                    </div>
                </div>

                {canEnterData && (
                    <Link className="new-visit-btn" href="/data-entry">
                        <Plus aria-hidden /> New entry
                    </Link>
                )}
            </div>

            <nav className="sidebar-nav" aria-label="Main">
                {TENANT_SECTION_ORDER.map((section) => (
                    <NavGroup key={section} label={section} items={items} url={url} all={items} />
                ))}

                {/* Links with no section (the central style guide) render ungrouped. */}
                {items
                    .filter((item) => !item.section)
                    .map((item) => (
                        <NavItem key={item.href} item={item} url={url} all={items} />
                    ))}
            </nav>

            {user && (
                <div className="sidebar-footer">
                    <div className="user-card">
                        <div className="user-avatar" aria-hidden>
                            {initials(user.name)}
                        </div>
                        <div className="user-info-text">
                            <div className="uname">{user.name}</div>
                            <div className="uemail ltr">{user.email}</div>
                        </div>
                        <ChevronsUpDown className="user-chev" aria-hidden />
                    </div>
                </div>
            )}
        </aside>
    );
}

function NavGroup({
    label,
    items,
    url,
    all,
}: {
    label: NavSection;
    items: NavLink[];
    url: string;
    all: NavLink[];
}) {
    const group = items.filter((item) => item.section === label);

    if (group.length === 0) {
        return null;
    }

    return (
        <div className="nav-section">
            <div className="nav-section-title">{label}</div>
            {group.map((item) => (
                <NavItem key={item.href} item={item} url={url} all={all} />
            ))}
        </div>
    );
}

/**
 * The signature detail of the whole design: the active item is a solid `--primary` pill
 * with white bold text, a soft shadow and a 4px `--accent` bar on the outer edge.
 */
function NavItem({ item, url, all }: { item: NavLink; url: string; all: NavLink[] }) {
    const Icon: LucideIcon = item.icon;
    const active = isActiveNav(url, item.href, all);

    return (
        <Link
            href={item.href}
            className={`nav-item${active ? ' active' : ''}`}
            aria-current={active ? 'page' : undefined}
        >
            <Icon className="lead" aria-hidden />
            <span>{item.label}</span>
        </Link>
    );
}
