<?php

declare(strict_types=1);

namespace App\Modules\Findings\Models;

use App\Modules\Access\Models\User;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Findings\Enums\ActionStatus;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A corrective action (CAPA) addressing a finding (ERD §5.F). Created `open`, marked `implemented`
 * when the fix lands, and `verified` by the single approver during Approve & Close (D4). CASCADEs
 * with its finding. Audited via LogsActivity.
 *
 * @property int $id
 * @property int $finding_id
 * @property string|null $root_cause
 * @property string|null $action_plan
 * @property int $owner_id
 * @property ActionStatus $status
 * @property int|null $verified_by
 * @property Carbon|null $target_date
 * @property Carbon|null $implemented_at
 * @property Carbon|null $verified_at
 */
class CorrectiveAction extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'finding_id',
        'root_cause',
        'action_plan',
        'owner_id',
        'target_date',
        'implemented_at',
        'status',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return BelongsTo<Finding, $this>
     */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(Finding::class);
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
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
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
            'status' => ActionStatus::class,
            'target_date' => 'date',
            'implemented_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
