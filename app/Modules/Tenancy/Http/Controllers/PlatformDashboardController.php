<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Jobs\RefreshPlatformMetricsJob;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\PlatformAnalyticsData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The Platform Console home: the work queue, the portfolio trend cards, the per-client health table
 * and the recent activity feed — one fixed, curated read of the portfolio, **scoped to the signed-in
 * staff member** (super admin = whole portfolio; consultant = assigned orgs only, R2).
 *
 * The page is deliberately not personalizable. The platform metric space is fixed and small, and a
 * board every reader arranges differently cannot be reasoned about ("did you see the overdue
 * count?" has no answer if the reader unpinned it). Per-user arrangement belongs to the *tenant*
 * Dashboards feature, where the metrics themselves are user-defined.
 */
final class PlatformDashboardController
{
    public function index(): InertiaResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return Inertia::render('Platform/Dashboard', [
            'analytics' => PlatformAnalyticsData::forUser($user),
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Recompute the portfolio rollup on demand. The dashboard reads denormalized `platform_metrics`
     * (refreshed hourly by the scheduler); this lets a staff member pull the latest immediately after
     * a client's data changes, instead of waiting for the next run. Runs synchronously so the
     * redirected page already shows fresh numbers.
     */
    public function refresh(): RedirectResponse
    {
        RefreshPlatformMetricsJob::dispatchSync();

        return back()->with('success', 'Portfolio metrics refreshed.');
    }
}
