<?php

declare(strict_types=1);

namespace App\Modules\Forms\Models;

use App\Modules\Forms\Enums\FieldType;
use App\Modules\Structure\Models\Activity;
use App\Shared\Concerns\LogsActivity;
use App\Shared\Concerns\Reorderable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A dynamic field on an activity's data-entry form (ERD §5.C). `technical_name` is fixed at
 * creation (formulas depend on it); `has_values` flips true on first data entry (Sprint 6)
 * and from then on locks the type (R19). Reorders within its activity.
 *
 * @property int $id
 * @property int $activity_id
 * @property string $name
 * @property string $technical_name
 * @property FieldType $type
 * @property bool $is_required
 * @property bool $has_values
 * @property array<string, mixed> $validation_rules
 */
class Field extends Model
{
    use LogsActivity;
    use Reorderable;

    /** @var list<string> */
    protected $fillable = [
        'activity_id',
        'name',
        'technical_name',
        'type',
        'is_required',
        'requires_evidence',
        'show_in_dashboard',
        'show_in_report',
        'validation_rules',
        'default_value',
        'has_values',
        'sort_order',
    ];

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FieldType::class,
            'is_required' => 'boolean',
            'requires_evidence' => 'boolean',
            'show_in_dashboard' => 'boolean',
            'show_in_report' => 'boolean',
            'has_values' => 'boolean',
            'validation_rules' => 'array',
            'default_value' => 'json',
        ];
    }
}
