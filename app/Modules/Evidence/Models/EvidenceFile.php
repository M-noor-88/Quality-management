<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Models;

use App\Modules\Access\Models\User;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An uploaded evidence file on the private `evidence` disk (ERD §5.G). At most one owner
 * (field value / record / finding / corrective action — enforced by a DB CHECK). When an owner
 * is removed the FK is nulled and `archived_at` is stamped — the row and on-disk file persist
 * (R13). `created_at` only (no updated_at): an evidence file is immutable once stored.
 *
 * @property int $id
 * @property string $storage_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property int $uploaded_by
 * @property int|null $field_value_id
 * @property Carbon|null $archived_at
 */
class EvidenceFile extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'storage_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'uploaded_by',
        'field_value_id',
        'activity_record_id',
        'finding_id',
        'corrective_action_id',
        'archived_at',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return BelongsTo<FieldValue, $this>
     */
    public function fieldValue(): BelongsTo
    {
        return $this->belongsTo(FieldValue::class);
    }

    /**
     * @return BelongsTo<ActivityRecord, $this>
     */
    public function activityRecord(): BelongsTo
    {
        return $this->belongsTo(ActivityRecord::class);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'archived_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
