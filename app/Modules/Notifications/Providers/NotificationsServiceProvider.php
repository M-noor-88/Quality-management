<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Providers;

use App\Modules\Findings\Events\CorrectiveActionAssigned;
use App\Modules\Findings\Events\FindingAssigned;
use App\Modules\Findings\Events\FindingClosed;
use App\Modules\Notifications\Listeners\AssignmentNotifier;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;

/**
 * Notifications module (tenant context): tasks + in-app notifications (Sprint 12). Reacts to Findings
 * assignment/close events by generating a task and an in-app alert (R-9 — in-app only). HTTP routes
 * live in routes/tenant.php so they get the tenancy stack.
 */
class NotificationsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Assignment → task + notification; close → notification (Arch §12, event-driven).
        Event::listen(FindingAssigned::class, AssignmentNotifier::class);
        Event::listen(CorrectiveActionAssigned::class, AssignmentNotifier::class);
        Event::listen(FindingClosed::class, AssignmentNotifier::class);
    }
}
