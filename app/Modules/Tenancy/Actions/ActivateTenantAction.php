<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;

/**
 * Restores a suspended/archived account to Active and clears the suspension fields.
 * Records the action (R28).
 */
final class ActivateTenantAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function execute(
        Tenant $tenant,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): Tenant {
        $tenant->update([
            'status' => TenantStatus::Active,
            'suspended_reason' => null,
            'suspended_at' => null,
        ]);

        $this->audit->execute(
            PlatformAuditAction::ActivatedTenant,
            $actor?->id,
            $tenant->id,
            [],
            $ip,
        );

        return $tenant;
    }
}
