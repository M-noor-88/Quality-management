import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { NotificationBell } from '@/Components/app-shell/NotificationBell';
import type { NotificationsShared } from '@/types';

const mockUsePage = vi.fn();

vi.mock('@inertiajs/react', () => ({
    router: { post: vi.fn(), visit: vi.fn() },
    usePage: () => mockUsePage(),
}));

function setNotifications(notifications: NotificationsShared | null) {
    mockUsePage.mockReturnValue({ props: { notifications } });
}

describe('NotificationBell', () => {
    beforeEach(() => mockUsePage.mockReset());

    it('shows the unread count badge', () => {
        setNotifications({ unread: 3, items: [] });
        render(<NotificationBell />);
        expect(screen.getByLabelText('3 unread')).toBeInTheDocument();
        expect(screen.getByText('3')).toBeInTheDocument();
    });

    it('caps the displayed count at 9+', () => {
        setNotifications({ unread: 12, items: [] });
        render(<NotificationBell />);
        expect(screen.getByText('9+')).toBeInTheDocument();
    });

    it('shows no count badge when nothing is unread', () => {
        setNotifications({ unread: 0, items: [] });
        render(<NotificationBell />);
        expect(screen.queryByText(/unread/)).not.toBeInTheDocument();
        expect(screen.getByLabelText('Notifications')).toBeInTheDocument();
    });

    it('still renders the bell when notifications are absent (central side)', () => {
        setNotifications(null);
        render(<NotificationBell />);
        expect(screen.getByLabelText('Notifications')).toBeInTheDocument();
    });
});
