<?php

declare(strict_types=1);

namespace App\Modules\Findings\Events;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Models\Finding;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when a finding is raised and assigned to its owner. The Notifications module reacts (a task
 * for the owner + an in-app alert); Findings stays unaware of who listens (Arch §12).
 */
final class FindingAssigned
{
    use Dispatchable;

    public function __construct(
        public readonly Finding $finding,
        public readonly User $actor,
    ) {}
}
