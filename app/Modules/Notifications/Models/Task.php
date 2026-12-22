<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Models\CorrectiveAction;
use App\Modules\Findings\Models\Finding;
use App\Modules\Notifications\Enums\TaskPriority;
use App\Modules\Notifications\Enums\TaskStatus;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A unit of assigned work (ERD §5.H). Generated when a finding or corrective action is assigned, it
 * links back to its source so the queue can deep-link. Audited via LogsActivity (creation +
 * completion show in the audit trail).
 *
 * @property int $id
 * @property string $title
 * @property int|null $assignee_id
 * @property TaskPriority $priority
 * @property TaskStatus $status
 * @property int $created_by
 * @property int|null $finding_id
 * @property int|null $corrective_action_id
 * @property Carbon|null $due_date
 * @property Carbon|null $completed_at
 */
class Task extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'title',
        'description',
        'assignee_id',
        'priority',
        'status',
        'due_date',
        'finding_id',
        'corrective_action_id',
        'created_by',
        'completed_at',
    ];

    /** True once the SLA date has passed and the task is not done (derived, never stored). */
    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && ! $this->status->isDone()
            && $this->due_date->startOfDay()->lt(Carbon::today());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<Finding, $this>
     */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(Finding::class);
    }

    /**
     * @return BelongsTo<CorrectiveAction, $this>
     */
    public function correctiveAction(): BelongsTo
    {
        return $this->belongsTo(CorrectiveAction::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }
}
