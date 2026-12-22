<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A widget's placement on a dashboard (ERD §5.E pivot + layout). `position` holds the
 * react-grid-layout coordinates ({x,y,w,h}); it is written by the Sprint 10 canvas (R-9). The
 * model lands now so the schema is complete and relations resolve.
 *
 * @property int $id
 * @property int $dashboard_id
 * @property int $widget_id
 * @property array{x: int, y: int, w: int, h: int} $position
 * @property int $sort_order
 */
class DashboardWidget extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'dashboard_id',
        'widget_id',
        'position',
        'sort_order',
    ];

    /**
     * @return BelongsTo<Dashboard, $this>
     */
    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class);
    }

    /**
     * @return BelongsTo<Widget, $this>
     */
    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'array',
        ];
    }
}
