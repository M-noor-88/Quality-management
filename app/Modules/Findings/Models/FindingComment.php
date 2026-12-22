<?php

declare(strict_types=1);

namespace App\Modules\Findings\Models;

use App\Modules\Findings\Enums\FindingCommentAuthorKind;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message on a finding's discussion thread (ERD §5.F). NOT pinned to a connection, so it
 * resolves inside the current tenant's schema. The author may be a tenant user or a central
 * consultant — `author_id` is therefore un-FK'd and `author_name` is cached for display. Audited
 * via LogsActivity (the org-side trail; consultant writes carry a null causer, which spatie allows).
 *
 * @property int $id
 * @property int $finding_id
 * @property FindingCommentAuthorKind $author_kind
 * @property int $author_id
 * @property string $author_name
 * @property string $body
 * @property Carbon|null $created_at
 */
class FindingComment extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'finding_id',
        'author_kind',
        'author_id',
        'author_name',
        'body',
    ];

    /**
     * @return BelongsTo<Finding, $this>
     */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(Finding::class);
    }

    public function isConsultant(): bool
    {
        return $this->author_kind === FindingCommentAuthorKind::Consultant;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'author_kind' => FindingCommentAuthorKind::class,
        ];
    }
}
