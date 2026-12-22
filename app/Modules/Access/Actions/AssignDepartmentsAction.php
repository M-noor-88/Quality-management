<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\User;

/**
 * Sets a user's department scope (the M:N `user_departments` pivot) — the scope half of
 * RBAC (D1). Replaces the full set.
 *
 * @param  list<int>  $departmentIds
 */
final class AssignDepartmentsAction
{
    public function execute(User $user, array $departmentIds): void
    {
        $user->departments()->sync($departmentIds);
    }
}
