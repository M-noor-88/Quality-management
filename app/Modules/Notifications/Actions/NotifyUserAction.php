<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Notifications\Notifications\InAppNotification;

/**
 * Sends one in-app notification to a user (Laravel database channel). The single entry point for
 * raising an alert, so callers never touch the notification class directly. In-app only (R-9).
 */
final class NotifyUserAction
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(User $user, array $payload): void
    {
        $user->notify(new InAppNotification($payload));
    }
}
