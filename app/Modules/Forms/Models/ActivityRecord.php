<?php

declare(strict_types=1);

namespace App\Modules\Forms\Models;

use App\Modules\Access\Models\User;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Structure\Models\Activity;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One filling of an activity's form for a reference period (ERD §5.C). Holds the header; the
 * typed values hang off it as `field_values`. Audited via LogsActivity.
 *
 * @property int $id
 * @property int $activity_id
 * @property Carbon $period_date
 * @property RecordStatus $status
 * @property int $created_by
 * @property int|null $updated_by
 */
class ActivityRecord extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['activity_id', 'period_date', 'status', 'created_by', 'updated_by'];

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * @return HasMany<FieldValue, $this>
     */
    public function fieldValues(): HasMany
    {
        return $this->hasMany(FieldValue::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_date' => 'date',
            'status' => RecordStatus::class,
        ];
    }
}
