<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Policies;

use App\Modules\Access\Models\User;

/**
 * Widget management is structure/analytics configuration — admin-only (R-4, D1), mirroring
 * FieldPolicy / CalculatedFieldPolicy. `before()` admits admins; every other ability is denied.
 * Viewing the *rendered data* is a separate concern, gated by the `view_dashboard` permission on
 * the ChartData route — so non-admins can read dashboards without being able to edit widgets.
 */
final class WidgetPolicy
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
}
