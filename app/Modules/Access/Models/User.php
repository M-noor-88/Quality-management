<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Modules\Access\Enums\RoleSlug;
use App\Modules\Access\Enums\UserStatus;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A tenant employee — the identity behind the `web` guard (ERD §5.A). NOT pinned to a
 * connection, so it follows the tenancy-switched default connection: every query and the
 * auth lookup resolve inside the current tenant's schema.
 *
 * RBAC: role (one — D1) + departments (M:N scope). `admin` bypasses permission checks.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserStatus $status
 */
class User extends Authenticatable
{
    use LogsActivity;
    use Notifiable;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'role_id', 'status'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return BelongsToMany<Department, $this>
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'user_departments');
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === RoleSlug::Admin;
    }

    public function hasPermission(string $permission): bool
    {
        return (bool) $this->role?->hasPermission($permission);
    }

    /**
     * @return list<int>
     */
    public function departmentIds(): array
    {
        return $this->departments->pluck('id')->all();
    }

    public function inDepartment(int $departmentId): bool
    {
        return in_array($departmentId, $this->departmentIds(), true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'password' => 'hashed',
        ];
    }
}
