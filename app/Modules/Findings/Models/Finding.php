<?php

declare(strict_types=1);

namespace App\Modules\Findings\Models;

use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Findings\Enums\FindingSeverity;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Structure\Models\ManagementSystem;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A finding — a non-conformity raised against a management system (ERD §5.F). It carries the
 * violated standard + owning department (the RBAC scope), an owner and the raiser, and runs the
 * ISO closed loop via its `status`. `due_date` is the SLA deadline; overdue is derived. Audited
 * via LogsActivity.
 *
 * @property int $id
 * @property string $title
 * @property FindingSeverity $severity
 * @property FindingStatus $status
 * @property int $management_system_id
 * @property int $department_id
 * @property int $owner_id
 * @property int $raised_by
 * @property int|null $closed_by
 * @property Carbon|null $due_date
 * @property Carbon|null $closed_at
 */
class Finding extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'activity_record_id',
        'title',
        'severity',
        'management_system_id',
        'department_id',
        'owner_id',
        'clause_ref',
        'description',
        'status',
        'due_date',
        'raised_by',
        'closed_by',
        'closed_at',
    ];

    /** True when the SLA deadline has passed and the finding is not yet closed (derived, never stored). */
    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && ! $this->status->isClosed()
            && $this->due_date->startOfDay()->lt(Carbon::today());
    }

    /**
     * @return BelongsTo<ManagementSystem, $this>
     */
    public function managementSystem(): BelongsTo
    {
        return $this->belongsTo(ManagementSystem::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function raisedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return BelongsTo<ActivityRecord, $this>
     */
    public function activityRecord(): BelongsTo
    {
        return $this->belongsTo(ActivityRecord::class);
    }

    /**
     * @return HasMany<CorrectiveAction, $this>
     */
    public function correctiveActions(): HasMany
    {
        return $this->hasMany(CorrectiveAction::class);
    }

    /**
     * The discussion thread (org users ↔ assigned consultant), oldest first.
     *
     * @return HasMany<FindingComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(FindingComment::class)->orderBy('id');
    }

    /**
     * @return HasMany<EvidenceFile, $this>
     */
    public function evidence(): HasMany
    {
        return $this->hasMany(EvidenceFile::class)->whereNull('archived_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity' => FindingSeverity::class,
            'status' => FindingStatus::class,
            'due_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }
}
