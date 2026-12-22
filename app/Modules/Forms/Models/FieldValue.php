<?php

declare(strict_types=1);

namespace App\Modules\Forms\Models;

use App\Modules\Evidence\Models\EvidenceFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single typed value of one field on one record (ERD §5.C). The scalar is wrapped in the
 * `{ "v": <scalar> }` envelope (`value`); for numeric types it is mirrored into `numeric_value`
 * for fast aggregation. Attached evidence (if any) points back here via `field_value_id`.
 *
 * @property int $id
 * @property int $activity_record_id
 * @property int $field_id
 * @property array{v: mixed} $value
 * @property string|null $numeric_value
 */
class FieldValue extends Model
{
    /** @var list<string> */
    protected $fillable = ['activity_record_id', 'field_id', 'value', 'numeric_value'];

    /**
     * @return BelongsTo<Field, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    /**
     * @return BelongsTo<ActivityRecord, $this>
     */
    public function record(): BelongsTo
    {
        return $this->belongsTo(ActivityRecord::class, 'activity_record_id');
    }

    /**
     * Live (non-archived) evidence attached to this value.
     *
     * @return HasMany<EvidenceFile, $this>
     */
    public function evidence(): HasMany
    {
        return $this->hasMany(EvidenceFile::class, 'field_value_id')->whereNull('archived_at');
    }

    /**
     * The unwrapped scalar inside the envelope.
     */
    public function scalar(): mixed
    {
        return $this->value['v'] ?? null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
