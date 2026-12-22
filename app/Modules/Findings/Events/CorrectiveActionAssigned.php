<?php

declare(strict_types=1);

namespace App\Modules\Findings\Events;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Models\CorrectiveAction;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when a corrective action is created and assigned to its owner — the Sprint 12 goal: a CAPA
 * assignment becomes a task + a notification. The listener lives in the Notifications module.
 */
final class CorrectiveActionAssigned
{
    use Dispatchable;

    public function __construct(
        public readonly CorrectiveAction $correctiveAction,
        public readonly User $actor,
    ) {}
}
