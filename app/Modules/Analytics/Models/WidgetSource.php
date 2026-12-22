<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use App\Modules\Forms\Models\Field;
use App\Modules\Formula\Models\CalculatedField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One data input of a widget (ERD §5.E) — exactly one of a field or a calculated field, enforced by
 * the `num_nonnulls(...) = 1` CHECK. A widget owns one or more of these; each becomes a series /
 * slice / column / KPI tile when resolved.
 *
 * @property int $id
 * @property int $widget_id
 * @property int|null $source_field_id
 * @property int|null $source_calculated_field_id
 * @property int $sort_order
 */
class WidgetSource extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'widget_id',
        'source_field_id',
        'source_calculated_field_id',
        'sort_order',
    ];

    /** True when this input is a calculated field rather than a raw field. */
    public function isCalculatedSource(): bool
    {
        return $this->source_calculated_field_id !== null;
    }

    /**
     * @return BelongsTo<Widget, $this>
     */
    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class);
    }

    /**
     * @return BelongsTo<Field, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class, 'source_field_id');
    }

    /**
     * @return BelongsTo<CalculatedField, $this>
     */
    public function calculatedField(): BelongsTo
    {
        return $this->belongsTo(CalculatedField::class, 'source_calculated_field_id');
    }
}
