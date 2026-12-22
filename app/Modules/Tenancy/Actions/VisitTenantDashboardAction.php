<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;

/**
 * Records a platform-staff visit to a client's dashboard (R3.1 — every such read-only
 * peek must be audited). This action only writes the audit row; the caller performs the
 * actual redirect to the tenant subdomain. The visit is read-only by policy — platform
 * staff never modify tenant data or structure (Anchor §4.1).
 */
final class VisitTenantDashboardAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function execute(
        Tenant $tenant,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): PlatformAuditLog {
        return $this->audit->execute(
            PlatformAuditAction::VisitedDashboard,
            $actor?->id,
            $tenant->id,
            ['slug' => $tenant->slug],
            $ip,
        );
    }
}
