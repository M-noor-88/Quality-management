<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Modules\Access\Enums\RoleSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One of the 5 fixed tenant roles (ERD §5.A). Lives in the tenant schema (no pinned
 * connection — it follows the tenancy-switched default).
 *
 * @property RoleSlug $slug
 * @property list<string> $permissions
 */
class Role extends Model
{
    /** @var list<string> */
    protected $fillable = ['slug', 'name', 'permissions'];

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isAdmin(): bool
    {
        return $this->slug === RoleSlug::Admin;
    }

    public function hasPermission(string $permission): bool
    {
        return $this->isAdmin() || in_array($permission, $this->permissions, true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slug' => RoleSlug::class,
            'permissions' => 'array',
        ];
    }
}
