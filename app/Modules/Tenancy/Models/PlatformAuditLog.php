<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Append-only central audit row (ERD §4.6). The database also blocks UPDATE/DELETE
 * (trigger + REVOKE); this model refuses them at the application layer too, so a
 * stray `->update()`/`->delete()` fails loudly instead of hitting the DB error.
 *
 * Only `created_at` is tracked (no `updated_at` — rows are immutable).
 *
 * @property int $id
 * @property int|null $platform_user_id
 * @property string|null $tenant_id
 * @property PlatformAuditAction $action
 */
class PlatformAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $connection = 'pgsql';

    protected $table = 'platform_audit_logs';

    /** @var list<string> */
    protected $fillable = ['platform_user_id', 'tenant_id', 'action', 'properties', 'ip_address'];

    /**
     * @return BelongsTo<PlatformUser, $this>
     */
    public function platformUser(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        if ($this->exists) {
            throw new RuntimeException('platform_audit_logs is append-only (R-3).');
        }

        return parent::update($attributes, $options);
    }

    public function delete(): ?bool
    {
        throw new RuntimeException('platform_audit_logs is append-only (R-3).');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => PlatformAuditAction::class,
            'properties' => 'array',
        ];
    }
}
