<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Modules\Tenancy\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * Client organization (central schema). Schema-per-tenant: each tenant owns a
 * PostgreSQL schema named by `schema_name` (ERD §4.1).
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string $schema_name
 * @property TenantStatus $status
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;
    use HasDomains;

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * Real (non-virtual) columns — anything not listed is swallowed into `data`
     * by VirtualColumn on save, so every ERD column (incl. timestamps) must appear.
     *
     * @return list<string>
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'slug',
            'schema_name',
            'primary_standard',
            'status',
            'suspended_reason',
            'suspended_at',
            'created_at',
            'updated_at',
        ];
    }

    /**
     * The PG schema name is our explicit `schema_name` column (ERD §4.1), not
     * stancl's generated prefix+id. This drives DatabaseConfig::getName().
     */
    public function getInternal(string $key): mixed
    {
        if ($key === 'db_name') {
            return $this->schema_name;
        }

        return parent::getInternal($key);
    }

    /**
     * Run a callback in this tenant's context, restoring the previous context even if the
     * callback throws.
     *
     * stancl's TenantRun::run() reverts only on success (no try/finally), so a throwing
     * callback — e.g. reading a tenant whose schema exists but isn't fully migrated yet, right
     * after onboarding — leaves tenant context initialized and leaks the `tenant` connection into
     * the rest of the (central) request. Subsequent central reads then hit the tenant schema and
     * fail with "relation ... does not exist". This override makes the revert unconditional.
     *
     * @return mixed
     */
    public function run(callable $callback)
    {
        $originalTenant = tenant();

        tenancy()->initialize($this);

        try {
            return $callback($this);
        } finally {
            if ($originalTenant) {
                tenancy()->initialize($originalTenant);
            } else {
                tenancy()->end();
            }
        }
    }

    /**
     * The consultants assigned to advise this client (M:N via `consultant_assignments`, ERD §4.4).
     * The inverse of PlatformUser::assignedTenants — it lets the Console answer "who covers this
     * org?" in one eager load instead of a pivot query per row.
     *
     * @return BelongsToMany<PlatformUser, $this>
     */
    public function consultants(): BelongsToMany
    {
        return $this->belongsToMany(
            PlatformUser::class,
            'consultant_assignments',
            'tenant_id',
            'platform_user_id',
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'suspended_at' => 'datetime',
        ];
    }
}
