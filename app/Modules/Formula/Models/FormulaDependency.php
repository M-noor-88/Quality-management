<?php

declare(strict_types=1);

namespace App\Modules\Formula\Models;

use App\Modules\Forms\Models\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One edge of the dependency graph (ERD §5.D): a calculated field depends on exactly one input
 * — either a `field` or another `calculated_field` (DB CHECK guarantees exactly one). The table
 * carries only `created_at` (a dependency is never mutated; it is replaced wholesale on a
 * formula update), so the `updated_at` timestamp is disabled.
 *
 * @property int $id
 * @property int $calculated_field_id
 * @property int|null $depends_on_field_id
 * @property int|null $depends_on_calculated_field_id
 */
class FormulaDependency extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'calculated_field_id',
        'depends_on_field_id',
        'depends_on_calculated_field_id',
    ];

    /**
     * @return BelongsTo<CalculatedField, $this>
     */
    public function calculatedField(): BelongsTo
    {
        return $this->belongsTo(CalculatedField::class);
    }

    /**
     * @return BelongsTo<Field, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class, 'depends_on_field_id');
    }

    /**
     * @return BelongsTo<CalculatedField, $this>
     */
    public function dependsOnCalculatedField(): BelongsTo
    {
        return $this->belongsTo(CalculatedField::class, 'depends_on_calculated_field_id');
    }
}
