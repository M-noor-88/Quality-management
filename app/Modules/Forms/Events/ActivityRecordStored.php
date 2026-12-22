<?php

declare(strict_types=1);

namespace App\Modules\Forms\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired after an activity record is created, updated, or deleted (Arch §12 — event-driven cache
 * invalidation). It carries only the activity id; listeners (e.g. Analytics' widget-cache
 * invalidator) decide what to do. Keeping the payload minimal keeps Forms decoupled from the
 * modules that react — Forms doesn't know Analytics exists.
 */
final class ActivityRecordStored
{
    use Dispatchable;

    public function __construct(public readonly int $activityId) {}
}
