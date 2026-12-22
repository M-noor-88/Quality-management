<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Models\Widget;
use Illuminate\Support\Facades\Cache;

/**
 * Caches resolved widget payloads with event-driven invalidation (Arch §12). Keyed by
 * (widget_id, filters_hash) under a per-widget generation counter:
 *
 *     analytics:widget:{id}:g{gen}:{filtersHash}
 *
 * Invalidation just bumps `{id}:gen`, so every cached variant (all filter hashes) is abandoned at
 * once and the next read recomputes — O(1), no key enumeration. We deliberately avoid tagged-cache
 * flushing: stancl/tenancy force-merges a tenant tag into every cache call, so a `tags()->flush()`
 * would reset the tenant tag and wipe the *whole tenant's* cache, not just this widget. Generation
 * bumping sidesteps that. Stale entries fall out via the TTL safety net. All calls go through the
 * Cache facade, so the tenant bootstrapper scopes keys per tenant automatically (isolation is free).
 */
final class WidgetCache
{
    /** Safety-net TTL (seconds) in case an invalidation event is ever missed (Arch §12). */
    private const TTL = 3600;

    public function __construct(private readonly ChartDataResolver $resolver) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function remember(Widget $widget, array $filters = []): array
    {
        return Cache::remember(
            $this->key($widget->id, $filters),
            self::TTL,
            fn (): array => $this->resolver->resolve($widget, $filters),
        );
    }

    /** Abandon every cached variant of a widget by advancing its generation. */
    public function invalidate(int $widgetId): void
    {
        Cache::increment($this->generationKey($widgetId));
    }

    /**
     * @param  iterable<int>  $widgetIds
     */
    public function invalidateMany(iterable $widgetIds): void
    {
        foreach ($widgetIds as $widgetId) {
            $this->invalidate((int) $widgetId);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function key(int $widgetId, array $filters): string
    {
        $generation = (int) (Cache::get($this->generationKey($widgetId)) ?? 0);
        $hash = $filters === [] ? 'all' : substr(sha1((string) json_encode($filters)), 0, 16);

        return "analytics:widget:{$widgetId}:g{$generation}:{$hash}";
    }

    private function generationKey(int $widgetId): string
    {
        return "analytics:widget:{$widgetId}:gen";
    }
}
