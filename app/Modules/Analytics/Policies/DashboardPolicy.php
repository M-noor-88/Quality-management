<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Policies;

use App\Modules\Access\Enums\RoleSlug;
use App\Modules\Access\Models\User;

/**
 * Dashboards (R-4, D1): viewing is open to any holder of `view_dashboard`; composing (add/remove/
 * move widgets, save layout) is admin or manager only. `before()` admits admins; managers pass
 * `manage`; auditor/contributor/viewer are read-only. Gated server-side — the canvas hiding its
 * edit affordances is cosmetic; these checks are the real control.
 */
final class DashboardPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user): bool
    {
        return $user->hasPermission('view_dashboard');
    }

    public function manage(User $user): bool
    {
        return $user->role?->slug === RoleSlug::Manager;
    }
}
