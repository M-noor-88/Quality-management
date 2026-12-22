<?php

declare(strict_types=1);

namespace App\Modules\Access\Policies;

use App\Modules\Access\Models\User;

/**
 * User management is admin-only — it is not one of the 9 activity permissions, it's an
 * org-administration concern (D1). `before()` lets admins through; every other ability
 * falls through to `false`, so non-admins are denied.
 */
final class UserPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $model): bool
    {
        return false;
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
