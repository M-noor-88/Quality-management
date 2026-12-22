<?php

declare(strict_types=1);

namespace App\Modules\Structure\Models;

use App\Modules\Structure\Enums\ScheduleFrequency;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The recurring cadence an Admin attaches to an activity (one per activity). `next_due_on` is the
 * pointer to the current cycle's deadline — the daily reminder job advances it as cycles get a
 * data-entry record. The `last_reminded_for` / `last_warned_for` stamps hold the due-date already
 * notified about so a daily sweep never double-sends. Overdue is derived, not stored. Audited.
 *
 * @property int $id
 * @property int $activity_id
 * @property ScheduleFrequency $frequency
 * @property Carbon $next_due_on
 * @property int $reminder_lead_days
 * @property bool $is_active
 * @property Carbon|null $last_reminded_for
 * @property Carbon|null $last_warned_for
 * @property int $created_by
 */
class ActivitySchedule extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'activity_id',
        'frequency',
        'next_due_on',
        'reminder_lead_days',
        'is_active',
        'last_reminded_for',
        'last_warned_for',
        'created_by',
    ];

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /** The date the reminder starts firing — the lead window before the deadline. */
    public function remindFrom(): Carbon
    {
        return $this->next_due_on->copy()->subDays($this->reminder_lead_days);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frequency' => ScheduleFrequency::class,
            'next_due_on' => 'date',
            'reminder_lead_days' => 'integer',
            'is_active' => 'boolean',
            'last_reminded_for' => 'date',
            'last_warned_for' => 'date',
        ];
    }
}
