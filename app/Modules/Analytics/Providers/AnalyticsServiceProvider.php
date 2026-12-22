<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Providers;

use App\Modules\Analytics\Listeners\InvalidateWidgetCaches;
use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Policies\DashboardPolicy;
use App\Modules\Analytics\Policies\WidgetPolicy;
use App\Modules\Forms\Events\ActivityRecordStored;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

/**
 * Analytics module (tenant context): widgets, multi-level dashboards, ChartDataResolver, Redis-
 * cached widget data with event-driven invalidation. Widget management is admin-only (WidgetPolicy);
 * composing dashboards (the drag-and-drop builder) is admin/manager (DashboardPolicy, Sprint 10).
 * HTTP routes live in routes/tenant.php so they get the tenancy stack.
 */
class AnalyticsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(Widget::class, WidgetPolicy::class);
        Gate::policy(Dashboard::class, DashboardPolicy::class);

        // Invalidate dependent widget caches whenever an activity's records change (Arch §12).
        Event::listen(ActivityRecordStored::class, InvalidateWidgetCaches::class);
    }
}
