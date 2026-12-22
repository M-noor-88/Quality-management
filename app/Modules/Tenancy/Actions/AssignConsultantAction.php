<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;

/**
 * Assigns a consultant to a client organization (central `consultant_assignments`, super-admin
 * only — enforced at the controller/request). Idempotent: re-assigning an already-assigned
 * consultant is a no-op that preserves the original `created_at`. Audited (R3.1).
 */
final class AssignConsultantAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function execute(
        PlatformUser $consultant,
        Tenant $tenant,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): void {
        if ($consultant->assignedTenants()->whereKey($tenant->getKey())->exists()) {
            return;
        }

        $consultant->assignedTenants()->attach($tenant->getKey(), ['created_at' => Carbon::now()]);

        $this->audit->execute(
            PlatformAuditAction::AssignedConsultant,
            $actor?->id,
            $tenant->id,
            ['consultant_id' => $consultant->id, 'consultant_name' => $consultant->name],
            $ip,
        );
    }
}
