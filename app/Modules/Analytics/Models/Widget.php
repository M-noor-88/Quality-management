<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use App\Modules\Analytics\Enums\AggregationType;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\TimeFilter;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A chart definition (ERD §5.E). A widget draws from one or more sources (`widget_sources`), each a
 * field or a calculated field. `aggregation` applies to every source; `time_filter` is the default
 * time grouping (the viewer overrides it at view time). `config` holds presentation options
 * (colors, axis titles, thresholds). Audited via LogsActivity.
 *
 * @property int $id
 * @property string $name
 * @property ChartType $chart_type
 * @property AggregationType|null $aggregation
 * @property TimeFilter $time_filter
 * @property array<string, mixed> $config
 * @property int $created_by
 */
class Widget extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'chart_type',
        'aggregation',
        'time_filter',
        'config',
        'created_by',
    ];

    /**
     * The widget's data inputs — one series/slice/column/tile each (ERD §5.E).
     *
     * @return HasMany<WidgetSource, $this>
     */
    public function sources(): HasMany
    {
        return $this->hasMany(WidgetSource::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chart_type' => ChartType::class,
            'aggregation' => AggregationType::class,
            'time_filter' => TimeFilter::class,
            'config' => 'array',
        ];
    }
}
