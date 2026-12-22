<?php

declare(strict_types=1);

namespace App\Modules\Structure\Models;

use App\Modules\Structure\Enums\ActivityStatus;
use App\Shared\Concerns\LogsActivity;
use App\Shared\Concerns\Reorderable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An activity — a leaf of the structure tree under one process (ERD §5.B). Fields and data
 * entry attach here in later sprints. Reorders within its process.
 *
 * @property int $id
 * @property int $process_id
 * @property string $name
 * @property string $code
 * @property ActivityStatus $status
 */
class Activity extends Model
{
    use LogsActivity;
    use Reorderable;

    /** @var list<string> */
    protected $fillable = ['process_id', 'name', 'code', 'status', 'sort_order'];

    /**
     * @return BelongsTo<Process, $this>
     */
    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => ActivityStatus::class];
    }
}
