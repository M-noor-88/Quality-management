<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Jobs\ProvisionTenantJob;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Onboards a client organization (central context): records the tenant + its routing
 * subdomain, then provisions its schema via the queued ProvisionTenantJob.
 *
 * Idempotent: re-running with the same slug returns the existing tenant and re-runs
 * the (idempotent) job — never duplicates (Sprint 1 DoD, Arch §4.3).
 */
final class ProvisionTenantAction
{
    public function execute(
        string $name,
        string $slug,
        ?string $primaryStandard = null,
        bool $sync = false,
    ): Tenant {
        $tenant = DB::transaction(function () use ($name, $slug, $primaryStandard): Tenant {
            /** @var Tenant $tenant */
            $tenant = Tenant::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'schema_name' => 'tenant_'.$slug,
                    'primary_standard' => $primaryStandard,
                ],
            );

            // The subdomain label that routes to this tenant (e.g. acme.qms.example).
            $tenant->domains()->firstOrCreate(['domain' => $slug]);

            return $tenant;
        });

        // CLI/seeders provision synchronously for immediate feedback; production
        // onboarding (Sprint 2) queues it onto Horizon.
        $sync
            ? ProvisionTenantJob::dispatchSync($tenant)
            : ProvisionTenantJob::dispatch($tenant);

        return $tenant;
    }
}
