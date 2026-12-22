<?php

declare(strict_types=1);

namespace App\Modules\Findings\Models;

use App\Modules\Access\Models\User;
use App\Modules\Findings\Enums\NoteStatus;
use App\Modules\Structure\Models\ManagementSystem;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An org-level consultation note (ERD §5.F) — a recommendation a consultant leaves for the client,
 * which an Org Admin/Manager acknowledges. NOT pinned to a connection (resolves in the tenant
 * schema). The author is a central consultant (cached name, no cross-schema FK); `acknowledgedBy`
 * is the tenant user who reviewed it. Audited via LogsActivity (the acknowledge stamps the trail).
 *
 * @property int $id
 * @property int|null $management_system_id
 * @property string $title
 * @property string $body
 * @property int $author_id
 * @property string $author_name
 * @property NoteStatus $status
 * @property int|null $acknowledged_by
 * @property Carbon|null $acknowledged_at
 * @property Carbon|null $created_at
 */
class ConsultationNote extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'management_system_id',
        'title',
        'body',
        'author_id',
        'author_name',
        'status',
        'acknowledged_by',
        'acknowledged_at',
    ];

    /**
     * @return BelongsTo<ManagementSystem, $this>
     */
    public function managementSystem(): BelongsTo
    {
        return $this->belongsTo(ManagementSystem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => NoteStatus::class,
            'acknowledged_at' => 'datetime',
        ];
    }
}
