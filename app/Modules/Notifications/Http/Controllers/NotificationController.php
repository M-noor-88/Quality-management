<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * In-app notification reads. The bell renders from shared Inertia props (HandleInertiaRequests); these
 * endpoints only flip read state. Both are scoped to the current user's own notifications, so a user
 * can never mark someone else's read (R-4).
 */
final class NotificationController
{
    public function markRead(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->whereKey($id)->first()?->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
