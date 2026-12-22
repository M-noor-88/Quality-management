<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\User;

/**
 * The single RBAC decision point (Arch §15.2): Role permission + Department scope.
 *
 *   admin                       → allowed (bypass)
 *   has the permission?         → no  → denied
 *   department-scoped check?    → allowed only if the user belongs to that department
 *   no department (global)      → allowed
 *
 * Used by the EnforceRbac middleware, Policies, and (later) activity-scoped actions.
 * Department-less checks cover global abilities like `view_dashboard`.
 */
final class RbacGate
{
    public function allows(User $user, string $permission, ?int $departmentId = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasPermission($permission)) {
            return false;
        }

        return $departmentId === null || $user->inDepartment($departmentId);
    }

    public function denies(User $user, string $permission, ?int $departmentId = null): bool
    {
        return ! $this->allows($user, $permission, $departmentId);
    }
}
