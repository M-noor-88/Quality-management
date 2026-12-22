<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Controllers;

use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Services\DashboardResolver;
use App\Modules\Analytics\Services\OverviewMetrics;
use App\Modules\Analytics\Support\DashboardData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The tenant home (Sprint 14, Anchor §14 Scenario 6) — the org's executive landing page, available
 * to any authenticated user. It pairs a server-computed operational overview (findings/tasks/
 * compliance, department-scoped to the viewer — AC-6) with a **pinnable** strip that reuses the
 * Analytics dashboard engine: a singleton `home` dashboard the admin/manager composes from the
 * existing widgets (the same add/remove/layout endpoints as any other scope).
 *
 * The pinned strip + its data are only assembled for `view_dashboard` holders (R22/R23) — the
 * curated KPIs + the personal "your focus" band are for everyone.
 */
final class HomeDashboardController
{
    public function __construct(
        private readonly OverviewMetrics $metrics,
        private readonly DashboardResolver $resolver,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        $canViewAnalytics = $user->isAdmin() || $user->hasPermission('view_dashboard');

        $pinned = null;
        $canEdit = false;
        if ($canViewAnalytics) {
            $home = $this->resolver->resolve(ScopeType::Home, null);
            $pinned = DashboardData::forScope($home);
            $canEdit = $user->can('manage', $home);
        }

        return Inertia::render('Tenant/Dashboard', [
            'overview' => $this->metrics->forUser($user),
            'pinned' => $pinned,
            'canEdit' => $canEdit,
        ]);
    }
}
