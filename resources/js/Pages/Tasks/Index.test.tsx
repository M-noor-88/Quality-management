import { fireEvent, render, screen, within } from '@testing-library/react';
import type { ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import Index from '@/Pages/Tasks/Index';
import type { NotificationItem, TaskRow } from '@/types';

const post = vi.fn();
const visit = vi.fn();
const notifications = vi.hoisted(() => ({
    value: null as { unread: number; items: NotificationItem[] } | null,
}));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: { children: ReactNode; href: string }) => <a href={href}>{children}</a>,
    router: {
        reload: vi.fn(),
        visit: (...args: unknown[]) => visit(...args),
        post: (...args: unknown[]) => post(...args),
    },
    usePage: () => ({ props: { notifications: notifications.value } }),
}));
vi.mock('@/Layouts/AppLayout', () => ({
    AppLayout: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

afterEach(() => {
    notifications.value = null;
    window.localStorage.clear();
});

function notification(id: string, readAt: string | null = null): NotificationItem {
    return {
        id,
        readAt,
        createdAt: '2026-08-02T11:45:00Z',
        data: {
            type: 'finding_assigned',
            message: `You were assigned finding ${id}`,
            url: `/findings/${id}`,
        },
    };
}

function task(partial: Partial<TaskRow> = {}): TaskRow {
    return {
        id: 31,
        title: 'Implement the corrective action',
        description: null,
        status: 'pending',
        priority: 'high',
        dueDate: '2026-07-28',
        isOverdue: true,
        findingId: 118,
        findingTitle: 'Concrete cube strength below the mix design',
        createdAt: '2026-06-29T13:34:00Z',
        completedAt: null,
        ...partial,
    };
}

const done = task({
    id: 27,
    title: 'Address the finding',
    status: 'done',
    priority: 'medium',
    isOverdue: false,
    completedAt: '2026-06-30T09:00:00Z',
});

const kpis = { pending: 1, overdue: 1, done: 1 };

function table() {
    return screen.getByRole('table');
}

describe('Tasks/Index', () => {
    it('opens on the open tab, so finished work does not hide the queue', () => {
        render(<Index tasks={[task(), done]} kpis={kpis} />);

        expect(within(table()).getAllByRole('row')).toHaveLength(2); // header + the open task
        expect(screen.getByText('#31')).toBeInTheDocument();
        expect(screen.queryByText('#27')).not.toBeInTheDocument();
    });

    it('switches to the done and all tabs', () => {
        render(<Index tasks={[task(), done]} kpis={kpis} />);

        fireEvent.click(screen.getByRole('tab', { name: /Done/ }));
        expect(screen.getByText('#27')).toBeInTheDocument();
        expect(screen.queryByText('#31')).not.toBeInTheDocument();

        fireEvent.click(screen.getByRole('tab', { name: /All/ }));
        expect(within(table()).getAllByRole('row')).toHaveLength(3);
    });

    it('completes a task through the assignee-scoped endpoint', () => {
        post.mockClear();
        render(<Index tasks={[task()]} kpis={kpis} />);

        fireEvent.click(screen.getByRole('button', { name: /Mark done/i }));
        expect(post).toHaveBeenCalledWith('/tasks/31/complete', {}, { preserveScroll: true });
    });

    it('does not offer Mark done on a task that is already complete', () => {
        render(<Index tasks={[done]} kpis={{ pending: 0, overdue: 0, done: 1 }} />);

        fireEvent.click(screen.getByRole('tab', { name: /All/ }));
        expect(screen.queryByRole('button', { name: /Mark done/i })).not.toBeInTheDocument();
        expect(screen.getByText(/Done 2026-06-30/)).toBeInTheDocument();
    });

    it('counts the distinct findings behind the queue', () => {
        render(
            <Index
                tasks={[task(), task({ id: 32 }), task({ id: 33, findingId: 122 })]}
                kpis={{ pending: 3, overdue: 1, done: 0 }}
            />,
        );

        // Three tasks, two findings — the KPI is of sources, not of rows.
        const sources = screen.getByText('SOURCES').closest('a');
        expect(sources).not.toBeNull();
        expect(within(sources as HTMLElement).getByText('2')).toBeInTheDocument();
    });

    it('shows the empty state when nothing is assigned', () => {
        render(<Index tasks={[]} kpis={{ pending: 0, overdue: 0, done: 0 }} />);

        expect(screen.getByText(/Nothing assigned to you/i)).toBeInTheDocument();
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
    });

    it('swaps the table for cards and remembers the choice', () => {
        const { unmount } = render(<Index tasks={[task()]} kpis={kpis} />);

        fireEvent.click(screen.getByRole('button', { name: 'Cards' }));
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
        expect(screen.getByText('#31')).toBeInTheDocument();
        unmount();

        render(<Index tasks={[task()]} kpis={kpis} />);
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
    });

    it('shows the task description in cards, which the table has no room for', () => {
        render(<Index tasks={[task({ description: 'Schedule the core test.' })]} kpis={kpis} />);

        expect(screen.queryByText('Schedule the core test.')).not.toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Cards' }));
        expect(screen.getByText('Schedule the core test.')).toBeInTheDocument();
    });

    it('shows the five newest notifications, then reveals the rest in a scroll region', () => {
        const items = Array.from({ length: 8 }, (_, index) => notification(`n${index}`));
        notifications.value = { unread: 8, items };
        render(<Index tasks={[task()]} kpis={kpis} />);

        expect(screen.getByText(/assigned finding n0/)).toBeInTheDocument();
        expect(screen.queryByText(/assigned finding n7/)).not.toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /Show all 8 notifications/i }));
        expect(screen.getByText(/assigned finding n7/)).toBeInTheDocument();
        expect(screen.getByRole('region', { name: 'All notifications' })).toHaveClass('reveal-scroll');

        fireEvent.click(screen.getByRole('button', { name: /Show fewer/i }));
        expect(screen.queryByText(/assigned finding n7/)).not.toBeInTheDocument();
    });

    it('does not offer Show more when the feed is already short', () => {
        notifications.value = { unread: 1, items: [notification('n1')] };
        render(<Index tasks={[task()]} kpis={kpis} />);

        expect(screen.queryByRole('button', { name: /Show all/i })).not.toBeInTheDocument();
    });

    it('marks an unread notification read before following it', () => {
        post.mockClear();
        visit.mockClear();
        notifications.value = { unread: 1, items: [notification('n1')] };
        render(<Index tasks={[task()]} kpis={kpis} />);

        fireEvent.click(screen.getByText(/assigned finding n1/));

        expect(post).toHaveBeenCalledWith('/notifications/n1/read', {}, { preserveScroll: true });
        expect(visit).toHaveBeenCalledWith('/findings/n1');
    });
});
