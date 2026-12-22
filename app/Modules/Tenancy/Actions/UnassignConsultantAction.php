<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;

/**
 * Removes a consultant's assignment to a client organization (super-admin only). Idempotent and
 * audited (R3.1). The consultant immediately loses Console access to that org (every consultation
 * controller re-checks `assignedTenants()` before entering the tenant schema).
 */
final class UnassignConsultantAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function execute(
        PlatformUser $consultant,
        Tenant $tenant,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): void {
        $detached = $consultant->assignedTenants()->detach($tenant->getKey());

        if ($detached === 0) {
            return;
        }

        $this->audit->execute(
            PlatformAuditAction::UnassignedConsultant,
            $actor?->id,
            $tenant->id,
            ['consultant_id' => $consultant->id, 'consultant_name' => $consultant->name],
            $ip,
        );
    }
}
