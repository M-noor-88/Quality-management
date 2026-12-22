<?php

declare(strict_types=1);

namespace App\Modules\Structure\Models;

use App\Modules\Access\Models\Department;
use App\Shared\Concerns\LogsActivity;
use App\Shared\Concerns\Reorderable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A process — one management system × one department (D8). The pair is mandatory; sharing a
 * process across standards (M:N) is Phase 2. Reorders within its (management_system,
 * department) sibling group.
 *
 * @property int $id
 * @property int $management_system_id
 * @property int $department_id
 * @property string $name
 * @property string $code
 */
class Process extends Model
{
    use LogsActivity;
    use Reorderable;

    /** @var list<string> */
    protected $fillable = ['management_system_id', 'department_id', 'name', 'code', 'sort_order'];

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
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }
}
