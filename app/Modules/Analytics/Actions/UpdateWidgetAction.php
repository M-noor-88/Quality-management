<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Actions;

use App\Modules\Analytics\Models\Widget;
use App\Modules\Analytics\Services\WidgetCache;
use Illuminate\Support\Facades\DB;

/**
 * Updates a widget's definition (sources / aggregation / chart type / default grouping / config).
 * Re-validates the source rules (R-3), replaces its `widget_sources` wholesale, then invalidates the
 * widget's cached data since its shape may have changed. Audited via LogsActivity on the model.
 */
final class UpdateWidgetAction
{
    use EnsuresWidgetSource;

    public function __construct(private readonly WidgetCache $cache) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(Widget $widget, array $input): Widget
    {
        /** @var list<array<string, mixed>> $sources */
        $sources = $input['sources'] ?? [];
        $this->assertSourcesValid($sources);

        DB::transaction(function () use ($widget, $input, $sources): void {
            $widget->update([
                'name' => $input['name'],
                'chart_type' => $input['chart_type'],
                'aggregation' => $input['aggregation'] ?? null,
                'time_filter' => $input['time_filter'] ?? 'all_time',
                'config' => $input['config'] ?? [],
            ]);

            $widget->sources()->delete();
            $this->syncSources($widget, $sources);
        });

        $this->cache->invalidate($widget->id);

        return $widget;
    }
}
