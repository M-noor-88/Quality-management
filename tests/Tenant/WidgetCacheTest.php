<?php

declare(strict_types=1);

use App\Modules\Access\Models\User;
use App\Modules\Analytics\Enums\AggregationType;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\TimeFilter;
use App\Modules\Analytics\Services\WidgetCache;
use App\Modules\Forms\Actions\StoreActivityRecordAction;
use Tests\Support\AnalyticsBuilder;

/*
| Widget data is cached (keyed by widget + filters under a per-widget generation) and invalidated
| by the ActivityRecordStored event. The cache is tenant-scoped automatically by stancl's cache
| bootstrapper. (CACHE_STORE=array in tests, which supports the generation increments.)
*/

it('serves cached data and refreshes only after invalidation', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    [$first, $second, $third] = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Kpi,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);
        $cache = app(WidgetCache::class);

        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-10', [$a['closed']->id => 5]);
        $first = $cache->remember($widget)['tiles'][0]['value'];

        // A direct write (no event) must NOT be seen — the value is served from cache.
        AnalyticsBuilder::record($a['activity']->id, $userId, '2026-01-20', [$a['closed']->id => 10]);
        $second = $cache->remember($widget)['tiles'][0]['value'];

        // After invalidation the next read recomputes (5 + 10).
        $cache->invalidate($widget->id);
        $third = $cache->remember($widget)['tiles'][0]['value'];

        return [$first, $second, $third];
    });

    expect($first)->toBe(5.0);
    expect($second)->toBe(5.0); // cache hit — stale by design until invalidated
    expect($third)->toBe(15.0);
});

it('invalidates a widget cache when a new record is stored', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    [$first, $second] = $this->tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $user = User::query()->findOrFail($userId);
        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Kpi,
            'source_field_id' => $a['closed']->id,
            'aggregation' => AggregationType::Sum,
            'time_filter' => TimeFilter::Monthly,
            'created_by' => $userId,
        ]);
        $cache = app(WidgetCache::class);
        $store = app(StoreActivityRecordAction::class);

        $store->execute($a['activity'], ['period_date' => '2026-01-10', 'values' => ['closed' => 5]], $user);
        $first = $cache->remember($widget)['tiles'][0]['value'];

        // Storing through the action fires ActivityRecordStored → the listener bumps the cache.
        $store->execute($a['activity'], ['period_date' => '2026-01-20', 'values' => ['closed' => 10]], $user);
        $second = $cache->remember($widget)['tiles'][0]['value'];

        return [$first, $second];
    });

    expect($first)->toBe(5.0);
    expect($second)->toBe(15.0); // the event-driven invalidation refreshed it
});
