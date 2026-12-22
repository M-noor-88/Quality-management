<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Modules\Tenancy\Enums\PlatformRole;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * QMS consulting staff (central schema, ERD §4.3) — the identity behind the
 * `platform` auth guard. Pinned to the central `pgsql` connection so it is never
 * resolved against a tenant schema, even if read inside a tenant context.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property PlatformRole $role
 * @property bool $is_active
 */
class PlatformUser extends Authenticatable
{
    use Notifiable;

    protected $connection = 'pgsql';

    protected $table = 'platform_users';

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    public function isSuperAdmin(): bool
    {
        return $this->role === PlatformRole::SuperAdmin;
    }

    /**
     * Tenants this consultant is assigned to serve (super admins see all — scoping
     * is applied in the query layer, not here).
     *
     * @return BelongsToMany<Tenant, $this>
     */
    public function assignedTenants(): BelongsToMany
    {
        return $this->belongsToMany(
            Tenant::class,
            'consultant_assignments',
            'platform_user_id',
            'tenant_id',
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => PlatformRole::class,
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
