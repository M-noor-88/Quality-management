<?php

declare(strict_types=1);

namespace App\Modules\Structure\Policies;

use App\Modules\Access\Models\User;

/**
 * Structure editing — management systems, processes, activities — is admin-only (R-4, D1).
 * One policy is registered for all three models: `before()` admits admins; every named
 * ability falls through to `false` for everyone else. Server-side gate, not UI hiding.
 */
final class StructurePolicy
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

    public function update(User $user): bool
    {
        return false;
    }

    public function delete(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
