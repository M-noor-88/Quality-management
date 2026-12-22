<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Notifications;

use Illuminate\Notifications\Notification;

/**
 * A single in-app notification (Laravel database channel only — no mail/broadcast in Phase 1, R-9).
 * The semantic kind lives inside the `data` payload (`type`, `message`, `url`, …) so the bell can
 * render and deep-link every notification through one class; the DB `type` column is this class.
 */
final class InAppNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private readonly array $payload) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->payload;
    }
}
