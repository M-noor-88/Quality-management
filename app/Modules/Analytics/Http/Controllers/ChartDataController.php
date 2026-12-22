<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Controllers;

use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Services\WidgetCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Serves a widget's resolved chart data as JSON — the sanctioned exception to "no fetch in pages"
 * (Arch §10.1): the dashboard fetches each widget's data lazily. The route is gated by the
 * `view_dashboard` permission, so any dashboard viewer can read it (widget *editing* stays
 * admin-only). The widget resolves via route-model binding in the tenant schema, so the response
 * is tenant-scoped; the payload is cached per (widget, filters) with event-driven invalidation
 * (Arch §12). Runtime filters: `time_filter` (the viewer's time grouping), a `from`/`to`
 * period-date range, and the dashboard's `department_id`/`management_system_id` scope. Invalid
 * values are ignored in the resolver (grouping → the widget default, dates/scope → unbounded).
 */
final class ChartDataController
{
    public function data(Request $request, Widget $widget, WidgetCache $cache): JsonResponse
    {
        $filters = [];
        foreach (['time_filter', 'from', 'to', 'department_id', 'management_system_id'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = (string) $request->query($key);
            }
        }

        return response()->json($cache->remember($widget, $filters));
    }
}
