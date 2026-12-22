<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;

/**
 * Archives a client account (Anchor §5.2): a long-term departure — data is retained
 * and readable by platform staff but the account is closed for tenant logins. Records
 * the action (R28). Reversible via ActivateTenantAction.
 */
final class ArchiveTenantAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function execute(
        Tenant $tenant,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): Tenant {
        $tenant->update([
            'status' => TenantStatus::Archived,
            'suspended_at' => now(),
        ]);

        $this->audit->execute(
            PlatformAuditAction::ArchivedTenant,
            $actor?->id,
            $tenant->id,
            [],
            $ip,
        );

        return $tenant;
    }
}
