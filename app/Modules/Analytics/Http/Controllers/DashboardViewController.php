<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Controllers;

use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Analytics\Services\DashboardResolver;
use App\Modules\Analytics\Support\DashboardData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Multi-level dashboard viewing (Sprint 10, D3). One page renders any scope's dashboard: the
 * `view_dashboard`-gated route resolves (find-or-create) the dashboard for the scope, then hands
 * the canvas its placed widgets + positions + the palette. `canEdit` (admin/manager via
 * DashboardPolicy) decides whether the drag-and-drop builder is live; everyone else gets it
 * read-only. Each widget fetches its own data lazily (the ChartData endpoint).
 */
final class DashboardViewController
{
    public function __construct(private readonly DashboardResolver $resolver) {}

    /** The single company-wide dashboard. */
    public function company(Request $request): InertiaResponse
    {
        return $this->render($request, $this->resolver->resolve(ScopeType::Company, null));
    }

    /** A scoped dashboard (activity/process/department/management_system). */
    public function show(Request $request, string $scopeType, int $scopeId): InertiaResponse
    {
        $type = ScopeType::tryFrom($scopeType);
        abort_if($type === null || ! $type->requiresScopeId(), 404);

        return $this->render($request, $this->resolver->resolve($type, $scopeId));
    }

    private function render(Request $request, Dashboard $dashboard): InertiaResponse
    {
        return Inertia::render('Dashboards/Show', [
            'dashboard' => DashboardData::forScope($dashboard),
            'filterOptions' => DashboardData::filterOptions(),
            'scopeLinks' => DashboardData::scopeLinks(),
            'canEdit' => $request->user()?->can('manage', $dashboard) ?? false,
        ]);
    }
}
