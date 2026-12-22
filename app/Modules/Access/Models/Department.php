<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * An org department (ERD §5.A). Departments + roles drive RBAC scope (D1).
 *
 * @property int $id
 * @property string $name
 * @property string $code
 */
class Department extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['name', 'code', 'manager_id', 'planned_user_count', 'sort_order'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_departments');
    }
}
