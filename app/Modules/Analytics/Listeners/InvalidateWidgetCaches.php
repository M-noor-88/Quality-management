<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Listeners;

use App\Modules\Analytics\Models\WidgetSource;
use App\Modules\Analytics\Services\WidgetCache;
use App\Modules\Forms\Events\ActivityRecordStored;
use App\Modules\Forms\Models\Field;
use App\Modules\Formula\Models\CalculatedField;

/**
 * When an activity's records change, invalidate the caches of every widget that draws from that
 * activity (Arch §12). A widget can have several sources, so we look through `widget_sources`:
 * coverage is complete because each source is a field or calculated field, and a calculated field
 * only ever references inputs within its own activity — so the affected widgets are precisely those
 * with a source among this activity's fields or KPIs.
 *
 * Runs synchronously: the dashboard must reflect a new entry immediately after save (Arch §20.2),
 * and bumping a few generation counters is cheap.
 */
final class InvalidateWidgetCaches
{
    public function __construct(private readonly WidgetCache $cache) {}

    public function handle(ActivityRecordStored $event): void
    {
        $fieldIds = Field::query()->where('activity_id', $event->activityId)->pluck('id')->all();
        $calcIds = CalculatedField::query()->where('activity_id', $event->activityId)->pluck('id')->all();

        $widgetIds = WidgetSource::query()
            ->whereIn('source_field_id', $fieldIds)
            ->orWhereIn('source_calculated_field_id', $calcIds)
            ->pluck('widget_id')
            ->unique();

        $this->cache->invalidateMany($widgetIds);
    }
}
