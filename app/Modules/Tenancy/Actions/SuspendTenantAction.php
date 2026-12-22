<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;

/**
 * Suspends a client account (Anchor §5.2): logins are blocked (EnsureTenantIsActive →
 * 403) but all data is preserved and the account is reversible. Records the action (R28).
 */
final class SuspendTenantAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function execute(
        Tenant $tenant,
        ?string $reason = null,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): Tenant {
        $tenant->update([
            'status' => TenantStatus::Suspended,
            'suspended_reason' => $reason,
            'suspended_at' => now(),
        ]);

        $this->audit->execute(
            PlatformAuditAction::SuspendedTenant,
            $actor?->id,
            $tenant->id,
            ['reason' => $reason],
            $ip,
        );

        return $tenant;
    }
}
