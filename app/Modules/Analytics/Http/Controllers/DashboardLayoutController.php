<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Controllers;

use App\Modules\Analytics\Actions\UpdateLayoutAction;
use App\Modules\Analytics\Exceptions\WidgetAlreadyOnDashboard;
use App\Modules\Analytics\Http\Requests\AddDashboardWidgetRequest;
use App\Modules\Analytics\Http\Requests\SaveLayoutRequest;
use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Services\DashboardLayoutManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Composing a dashboard — admin/manager only via DashboardPolicy::manage (R-4, gated server-side,
 * not just in the UI). Add/remove a widget redirect back so the page re-renders with the new
 * placement set; the frequent layout save (drag/resize, debounced on the client) is an XHR that
 * returns JSON, so the canvas never reloads mid-drag.
 */
final class DashboardLayoutController
{
    public function addWidget(AddDashboardWidgetRequest $request, Dashboard $dashboard, DashboardLayoutManager $manager): RedirectResponse
    {
        Gate::authorize('manage', $dashboard);

        $widget = Widget::query()->findOrFail((int) $request->validated('widget_id'));

        try {
            $manager->addWidget($dashboard, $widget);
        } catch (WidgetAlreadyOnDashboard) {
            return back()->withErrors(['widget_id' => 'That widget is already on this dashboard.']);
        }

        return back()->with('success', 'Widget added.');
    }

    public function removeWidget(Dashboard $dashboard, Widget $widget, DashboardLayoutManager $manager): RedirectResponse
    {
        Gate::authorize('manage', $dashboard);

        $manager->removeWidget($dashboard, $widget);

        return back()->with('success', 'Widget removed.');
    }

    public function saveLayout(SaveLayoutRequest $request, Dashboard $dashboard, UpdateLayoutAction $action): JsonResponse
    {
        Gate::authorize('manage', $dashboard);

        /** @var list<array{widget_id: int, x: int, y: int, w: int, h: int}> $layout */
        $layout = $request->validated('layout');
        $action->execute($dashboard, $layout);

        return response()->json(['ok' => true]);
    }
}
