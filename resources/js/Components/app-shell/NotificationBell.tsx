import { router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { useLivePoll } from '@/hooks/useLivePoll';
import { cn } from '@/lib/utils';
import type { NotificationItem, SharedProps } from '@/types';

/** The shared notifications prop — kept fresh by a light partial reload (no WebSockets, C5). */
const LIVE_PROPS = ['notifications'];

/** "2026-06-06 12:34" from an ISO timestamp. */
function when(iso: string | null): string {
    return iso ? iso.slice(0, 16).replace('T', ' ') : '';
}

/**
 * In-app notification bell — renders from shared Inertia props (unread count + the latest few).
 * Opening an item marks it read and deep-links; "Mark all read" clears the lot. In-app only (R-9);
 * the count badge shows the unread total.
 */
export function NotificationBell() {
    const notifications = usePage<SharedProps>().props.notifications ?? null;
    const unread = notifications?.unread ?? 0;
    const items = notifications?.items ?? [];

    // Keep the bell live: refresh just the shared notifications prop every 45s (paused when hidden).
    useLivePoll(LIVE_PROPS, 45000);

    function markRead(item: NotificationItem) {
        if (!item.readAt) {
            router.post(`/notifications/${item.id}/read`, {}, { preserveScroll: true });
        }
    }

    function open(item: NotificationItem) {
        markRead(item);
        if (item.data.url) {
            router.visit(item.data.url);
        }
    }

    function markAllRead() {
        router.post('/notifications/read-all', {}, { preserveScroll: true });
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button type="button" className="icon-btn" aria-label="Notifications">
                    <Bell aria-hidden />
                    {unread > 0 && (
                        <span className="nbadge" aria-label={`${unread} unread`}>
                            {unread > 9 ? '9+' : unread}
                        </span>
                    )}
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <div className="flex items-center justify-between gap-2 px-2 py-1.5">
                    <DropdownMenuLabel className="px-0 py-0">Notifications</DropdownMenuLabel>
                    {unread > 0 && (
                        <button
                            type="button"
                            onClick={markAllRead}
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Mark all read
                        </button>
                    )}
                </div>
                <DropdownMenuSeparator />

                {items.length === 0 ? (
                    <p className="px-2 py-6 text-center text-sm text-muted-foreground">
                        You&apos;re all caught up.
                    </p>
                ) : (
                    <div className="max-h-80 overflow-y-auto">
                        {items.map((item) => (
                            <DropdownMenuItem
                                key={item.id}
                                onSelect={() => open(item)}
                                className={cn('flex flex-col items-start gap-0.5', !item.readAt && 'bg-accent/40')}
                            >
                                <span className="flex w-full items-start gap-2">
                                    {!item.readAt && (
                                        <span
                                            className="mt-1.5 size-1.5 shrink-0 rounded-full bg-brand"
                                            aria-hidden
                                        />
                                    )}
                                    <span className="min-w-0 flex-1 whitespace-normal text-sm text-foreground">
                                        {item.data.message}
                                    </span>
                                </span>
                                {item.createdAt && (
                                    <span className="pl-3.5 text-xs text-muted-foreground">
                                        {when(item.createdAt)}
                                    </span>
                                )}
                            </DropdownMenuItem>
                        ))}
                    </div>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
