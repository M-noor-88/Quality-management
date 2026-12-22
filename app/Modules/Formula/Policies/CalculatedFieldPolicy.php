<?php

declare(strict_types=1);

namespace App\Modules\Formula\Policies;

use App\Modules\Access\Models\User;

/**
 * Calculated fields are structure configuration — admin-only (R-4, D1), mirroring FieldPolicy.
 * `before()` admits admins; every other ability is denied. Authoring tools (create/update/delete
 * + the live preview) are all gated here, server-side — never by hiding UI.
 */
final class CalculatedFieldPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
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

    public function preview(User $user): bool
    {
        return false;
    }
}
