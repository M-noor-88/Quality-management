import { Link, router } from '@inertiajs/react';
import { Home, LogOut, Menu, Search } from 'lucide-react';
import { Fragment, useEffect, useRef, type ChangeEvent } from 'react';

import { NotificationBell } from '@/Components/app-shell/NotificationBell';
import { ThemeSwitcher } from '@/Components/app-shell/ThemeSwitcher';
import type { BreadcrumbItem } from '@/types';

export interface HeaderSearch {
    /** Placeholder copy — name what is actually being filtered ("Search findings…"). */
    placeholder: string;
    value: string;
    onChange: (value: string) => void;
}

interface AppHeaderProps {
    breadcrumbs: BreadcrumbItem[];
    /** Label + href for the leading "home" crumb (the workspace or the Console). */
    home: { label: string; href: string };
    onOpenNav: () => void;
    /** Wire the ⌘K box to the page's own filtering. Absent → the box is not rendered. */
    search?: HeaderSearch;
    /** Rendered when the page owns no search, so the header keeps its balance. */
    notifications?: boolean;
}

/**
 * The sticky app header (design-system.css §4): drawer toggle · breadcrumb · ⌘K quick
 * filter · theme switcher · notifications · sign out. Shared by both shells.
 *
 * The search box filters the current page's already-loaded collection. It is deliberately
 * not a global cross-module search — that is a backend feature, not a redesign.
 */
export function AppHeader({
    breadcrumbs,
    home,
    onOpenNav,
    search,
    notifications = false,
}: AppHeaderProps) {
    const input = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (!search) {
            return;
        }

        function onKeyDown(event: KeyboardEvent) {
            if (event.key.toLowerCase() === 'k' && (event.metaKey || event.ctrlKey)) {
                event.preventDefault();
                input.current?.focus();
                input.current?.select();
            }
        }

        document.addEventListener('keydown', onKeyDown);

        return () => document.removeEventListener('keydown', onKeyDown);
    }, [search]);

    return (
        <header className="app-header">
            <button type="button" className="icon-btn menu-btn" onClick={onOpenNav} aria-label="Open navigation">
                <Menu aria-hidden />
            </button>

            <nav className="header-breadcrumb" aria-label="Breadcrumb">
                <Link href={home.href}>
                    <Home aria-hidden />
                    {home.label}
                </Link>
                {breadcrumbs.map((crumb, index) => (
                    <Fragment key={`${crumb.label}-${index}`}>
                        <span className="sep" aria-hidden>
                            ›
                        </span>
                        {crumb.href ? (
                            <Link href={crumb.href}>{crumb.label}</Link>
                        ) : (
                            <span className="current" aria-current="page">
                                {crumb.label}
                            </span>
                        )}
                    </Fragment>
                ))}
            </nav>

            {search ? (
                <div className="header-search">
                    <Search className="search-ic" aria-hidden />
                    <input
                        ref={input}
                        type="search"
                        value={search.value}
                        placeholder={search.placeholder}
                        aria-label={search.placeholder}
                        onChange={(event: ChangeEvent<HTMLInputElement>) => search.onChange(event.target.value)}
                    />
                    <span className="hotkey" aria-hidden>
                        <kbd>⌘</kbd>
                        <kbd>K</kbd>
                    </span>
                </div>
            ) : (
                <div className="header-spacer" aria-hidden />
            )}

            <div className="header-actions">
                <ThemeSwitcher />
                {notifications && <NotificationBell />}
                <button
                    type="button"
                    className="icon-btn"
                    onClick={() => router.post('/logout')}
                    aria-label="Sign out"
                >
                    <LogOut aria-hidden />
                </button>
            </div>
        </header>
    );
}
