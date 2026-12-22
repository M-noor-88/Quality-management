<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;

/**
 * Onboards a client organization from the Platform Console: provisions the tenant
 * (schema + migrations, via Sprint 1's ProvisionTenantAction — queued onto Horizon in
 * production), seeds an empty metrics row so it appears on the dashboard immediately,
 * and records the action in the central audit trail.
 */
final class CreateOrganizationAction
{
    public function __construct(
        private readonly ProvisionTenantAction $provision,
        private readonly RecordPlatformAudit $audit,
    ) {}

    public function execute(
        string $name,
        string $slug,
        ?string $primaryStandard = null,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): Tenant {
        $tenant = $this->provision->execute($name, $slug, $primaryStandard);

        PlatformMetric::query()->firstOrCreate(['tenant_id' => $tenant->id]);

        $this->audit->execute(
            PlatformAuditAction::CreatedTenant,
            $actor?->id,
            $tenant->id,
            ['name' => $name, 'slug' => $slug, 'primary_standard' => $primaryStandard],
            $ip,
        );

        return $tenant;
    }
}
