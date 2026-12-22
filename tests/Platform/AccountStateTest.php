<?php

declare(strict_types=1);

use App\Modules\Tenancy\Enums\TenantStatus;
use Illuminate\Support\Facades\DB;

/*
| Suspend blocks a tenant's workspace; activate restores it; archive closes it.
| Each transition is audited (R28).
|
| Note: a tenant-subdomain HTTP request leaves tenancy initialized in-process during
| tests (the cached tenant would otherwise be reused). We end tenancy before each
| status-dependent re-resolution so the middleware reloads the tenant fresh.
*/

it('suspends an organization, blocking its workspace, then reactivates it', function () {
    $admin = $this->superAdmin();
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    // Active: the tenant subdomain serves normally (guests see the welcome).
    tenancy()->end();
    $this->get('http://acme.localhost/')->assertOk();

    // Suspend → 403 on the tenant subdomain (no login while suspended).
    $this->actingAsPlatform($admin)
        ->post('http://localhost/organizations/acme/suspend', ['reason' => 'late payment'])
        ->assertRedirect();

    expect($tenant->fresh()->status)->toBe(TenantStatus::Suspended);

    tenancy()->end();
    $this->get('http://acme.localhost/')->assertForbidden();

    // Reactivate → 200 again.
    $this->actingAsPlatform($admin)
        ->post('http://localhost/organizations/acme/activate')
        ->assertRedirect();

    expect($tenant->fresh()->status)->toBe(TenantStatus::Active);

    tenancy()->end();
    $this->get('http://acme.localhost/')->assertOk();

    expect(auditCount('suspended_tenant', $tenant->id))->toBe(1);
    expect(auditCount('activated_tenant', $tenant->id))->toBe(1);
});

it('archives an organization', function () {
    $admin = $this->superAdmin();
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($admin)
        ->post('http://localhost/organizations/acme/archive')
        ->assertRedirect();

    expect($tenant->fresh()->status)->toBe(TenantStatus::Archived);

    tenancy()->end();
    $this->get('http://acme.localhost/')->assertForbidden();

    expect(auditCount('archived_tenant', $tenant->id))->toBe(1);
});

it('forbids a consultant from changing account state', function () {
    $consultant = $this->consultant();
    $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($consultant)
        ->post('http://localhost/organizations/acme/suspend', ['reason' => 'x'])
        ->assertForbidden();
});

function auditCount(string $action, string $tenantId): int
{
    // Pinned to the central connection — robust even if a prior request leaked tenancy.
    return DB::connection('pgsql')->table('platform_audit_logs')
        ->where('action', $action)
        ->where('tenant_id', $tenantId)
        ->count();
}
