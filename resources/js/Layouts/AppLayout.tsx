import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { AppHeader, type HeaderSearch } from '@/Components/app-shell/AppHeader';
import { Sidebar } from '@/Components/app-shell/Sidebar';
import { TooltipProvider } from '@/Components/ui/tooltip';
import { useCloseOnEscape } from '@/hooks/useCloseOnEscape';
import { useFlashToasts } from '@/hooks/useFlashToasts';
import type { BreadcrumbItem, SharedProps } from '@/types';

interface AppLayoutProps {
    breadcrumbs?: BreadcrumbItem[];
    /** Wire the header's ⌘K box to this page's own filtering (design-system.css §4). */
    search?: HeaderSearch;
    children: ReactNode;
}

/**
 * The tenant workspace shell (design-system.css §4): light 278px rail + sticky header +
 * a max-1400px content column. Below 1024px the rail becomes a drawer over a backdrop.
 */
export function AppLayout({ breadcrumbs = [], search, children }: AppLayoutProps) {
    const [navOpen, setNavOpen] = useState(false);
    const { props } = usePage<SharedProps>();

    useCloseOnEscape(navOpen, () => setNavOpen(false));
    // Surface server flash (success/error) as toasts — the same shared channel the Console uses.
    useFlashToasts(props.flash);

    return (
        <TooltipProvider delayDuration={300}>
            <div
                className={`sidebar-backdrop${navOpen ? ' open' : ''}`}
                onClick={() => setNavOpen(false)}
                aria-hidden
            />
            <div className="app-layout">
                <Sidebar open={navOpen} />
                <div className="app-main">
                    <AppHeader
                        breadcrumbs={breadcrumbs}
                        home={{ label: props.tenant?.name ?? 'Workspace', href: '/dashboard' }}
                        onOpenNav={() => setNavOpen(true)}
                        search={search}
                        notifications
                    />
                    <main className="app-content">{children}</main>
                </div>
            </div>
        </TooltipProvider>
    );
}
