<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\Lead;
use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Support\Facades\DB;

/**
 * The counts the Console rail carries beside each destination.
 *
 * A control plane's navigation should show queue depth — how many organizations, how many still
 * onboarding, how many enquiries are waiting. Without it every visit starts by opening a page to
 * find out whether it was worth opening.
 *
 * Shared on every Console response, so it is deliberately four `COUNT(*)`s against **central**
 * tables with no model hydration and no cross-schema reads. Consultant-scoped (R2) like every other
 * Console figure: the tally beside "Organizations" is the size of *your* portfolio.
 */
final class ConsoleNavCounts
{
    /**
     * @return array{organizations: int, onboarding: int, consultation: int, leads: int}
     */
    public static function forUser(PlatformUser $user): array
    {
        $scoped = $user->isSuperAdmin()
            ? null
            : $user->assignedTenants()->pluck('tenants.id')->all();

        // A consultant with no assignments has an empty scope, which `whereIn([])` renders
        // correctly as "nothing" — the branch below never has to special-case it.
        $tenants = DB::connection('pgsql')->table('tenants')
            ->when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped));

        $organizations = (clone $tenants)->count();

        // Still onboarding = not archived and not yet finished setup. A tenant with no rollup row
        // has not been seen by the hourly job at all, so it is still onboarding by definition —
        // hence the LEFT JOIN and the null check rather than an inner join.
        $onboarding = (clone $tenants)
            ->leftJoin('platform_metrics', 'platform_metrics.tenant_id', '=', 'tenants.id')
            ->where('tenants.status', '!=', TenantStatus::Archived->value)
            ->where(function ($q): void {
                $q->whereNull('platform_metrics.setup_completed')
                    ->orWhere('platform_metrics.setup_completed', false);
            })
            ->count();

        return [
            'organizations' => $organizations,
            'onboarding' => $onboarding,
            // Consultation lists the same scope as Organizations (ConsultationController::index),
            // so the tally is the same number rather than a second, subtly different count.
            'consultation' => $organizations,
            'leads' => $user->isSuperAdmin() ? Lead::query()->new()->count() : 0,
        ];
    }
}
