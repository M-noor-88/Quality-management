<?php

declare(strict_types=1);

namespace App\Modules\Findings\Events;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Models\Finding;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when a finding is approved & closed (the single approver, D4). The owner gets an in-app
 * notification that the loop is closed — no task (nothing left to do).
 */
final class FindingClosed
{
    use Dispatchable;

    public function __construct(
        public readonly Finding $finding,
        public readonly User $actor,
    ) {}
}
