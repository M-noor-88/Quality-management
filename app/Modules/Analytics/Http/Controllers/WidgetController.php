<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Controllers;

use App\Modules\Analytics\Actions\CreateWidgetAction;
use App\Modules\Analytics\Actions\DeleteWidgetAction;
use App\Modules\Analytics\Actions\UpdateWidgetAction;
use App\Modules\Analytics\Http\Requests\StoreWidgetRequest;
use App\Modules\Analytics\Http\Requests\UpdateWidgetRequest;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Support\WidgetData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Widget management — the chart builder (admin-only via WidgetPolicy). The index lists every
 * widget (rendered live from the ChartData endpoint) and feeds the 3-step ChartWizard its source
 * catalog. Mutations redirect back so the server-rendered list stays the source of truth.
 */
final class WidgetController
{
    public function index(Request $request): InertiaResponse
    {
        Gate::authorize('viewAny', Widget::class);

        return Inertia::render('Settings/Analytics/Index', [
            'widgets' => WidgetData::forIndex(),
            'sources' => WidgetData::sourceOptions(),
        ]);
    }

    public function store(StoreWidgetRequest $request, CreateWidgetAction $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Widget created.');
    }

    public function update(UpdateWidgetRequest $request, Widget $widget, UpdateWidgetAction $action): RedirectResponse
    {
        $action->execute($widget, $request->validated());

        return back()->with('success', 'Widget updated.');
    }

    public function destroy(Widget $widget, DeleteWidgetAction $action): RedirectResponse
    {
        Gate::authorize('delete', $widget);

        $action->execute($widget);

        return back()->with('success', 'Widget deleted.');
    }
}
