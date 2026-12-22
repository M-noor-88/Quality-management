<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformAuditLog;

/**
 * Writes one append-only row to `platform_audit_logs` (central). Must be called from
 * the central context — the audit table lives in `public`, so never invoke this while
 * tenancy is initialized (the pinned `pgsql` connection would point at the tenant schema).
 */
final class RecordPlatformAudit
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function execute(
        PlatformAuditAction $action,
        ?int $platformUserId,
        ?string $tenantId,
        array $properties = [],
        ?string $ip = null,
    ): PlatformAuditLog {
        return PlatformAuditLog::query()->create([
            'platform_user_id' => $platformUserId,
            'tenant_id' => $tenantId,
            'action' => $action,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $ip,
        ]);
    }
}
