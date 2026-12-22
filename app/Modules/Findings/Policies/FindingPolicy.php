<?php

declare(strict_types=1);

namespace App\Modules\Findings\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\RbacGate;
use App\Modules\Findings\Models\Finding;

/**
 * Findings authorization = permission × department scope (D1), gated server-side (R-4). The scoping
 * department is the finding's own `department_id`. `admin` bypasses via before().
 *
 *   view   → `view`   in the finding's department (Show page)
 *   update → `edit`   in scope (add/implement CAPA, attach evidence)
 *   close  → `close`  in scope (Approve & Close, Reopen)
 *
 * The `close` gate is the R16 control: Auditors lack the `close` permission, so they can never
 * close — the button is hidden AND the action is rejected. Creating a finding is checked separately
 * (against the chosen department) in the controller, since no Finding exists yet.
 */
final class FindingPolicy
{
    public function __construct(private readonly RbacGate $gate) {}

    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Finding $finding): bool
    {
        return $this->gate->allows($user, 'view', $finding->department_id);
    }

    public function update(User $user, Finding $finding): bool
    {
        return $this->gate->allows($user, 'edit', $finding->department_id);
    }

    public function close(User $user, Finding $finding): bool
    {
        return $this->gate->allows($user, 'close', $finding->department_id);
    }
}
