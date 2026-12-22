<?php

declare(strict_types=1);

namespace App\Modules\Forms\Policies;

use App\Modules\Access\Models\User;

/**
 * Field definitions are structure configuration — admin-only (R-4, D1). `before()` admits
 * admins; every other ability is denied. Server-side gate, not UI hiding.
 */
final class FieldPolicy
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
