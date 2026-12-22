<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

/*
| Onboarding a client organization from the Platform Console provisions a tenant
| (schema + migrations), seeds a metrics row, and records a central audit entry.
*/

it('onboards an organization end to end', function () {
    $admin = $this->superAdmin();

    $this->actingAsPlatform($admin)
        ->post('http://localhost/organizations', [
            'name' => 'Acme Manufacturing',
            'slug' => 'acme',
            'primary_standard' => 'ISO 9001:2015',
        ])
        ->assertRedirectContains('/organizations/acme');

    $tenant = Tenant::query()->where('slug', 'acme')->first();
    expect($tenant)->not->toBeNull();

    // The PostgreSQL schema was physically created and migrated.
    $schema = DB::selectOne("SELECT nspname FROM pg_namespace WHERE nspname = 'tenant_acme'");
    expect($schema)->not->toBeNull();

    // A metrics row and a 'created_tenant' audit row exist.
    expect(DB::table('platform_metrics')->where('tenant_id', $tenant->id)->exists())->toBeTrue();
    expect(
        DB::table('platform_audit_logs')
            ->where('action', 'created_tenant')
            ->where('tenant_id', $tenant->id)
            ->where('platform_user_id', $admin->id)
            ->exists()
    )->toBeTrue();
});

it('rejects a duplicate or reserved subdomain', function () {
    $admin = $this->superAdmin();
    $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($admin)
        ->post('http://localhost/organizations', ['name' => 'Acme Two', 'slug' => 'acme'])
        ->assertSessionHasErrors('slug');

    $this->actingAsPlatform($admin)
        ->post('http://localhost/organizations', ['name' => 'Reserved', 'slug' => 'admin'])
        ->assertSessionHasErrors('slug');
});

it('forbids a consultant from onboarding organizations', function () {
    $consultant = $this->consultant();

    $this->actingAsPlatform($consultant)
        ->post('http://localhost/organizations', ['name' => 'Acme', 'slug' => 'acme'])
        ->assertForbidden();
});

it('exposes a direct sign-in link into the tenant subdomain on the org page', function () {
    $admin = $this->superAdmin();
    $this->provision('Acme Manufacturing', 'acme');

    // The org admin reaches sign-in by clicking, not by hand-building the subdomain.
    $this->actingAsPlatform($admin)
        ->get('http://localhost/organizations/acme')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Organizations/Show')
            ->where('provisioned', true)
            ->where('workspaceUrl', 'http://acme.localhost/')
            ->where('loginUrl', 'http://acme.localhost/login'));
});

it('renders a provisioning state instead of 500 while the schema is not ready', function () {
    $admin = $this->superAdmin();
    $this->provision('Acme Manufacturing', 'acme');

    // Simulate the window after onboarding but before the queued ProvisionTenantJob runs.
    DB::statement('DROP SCHEMA "tenant_acme" CASCADE');

    $this->actingAsPlatform($admin)
        ->get('http://localhost/organizations/acme')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Organizations/Show')
            ->where('provisioned', false)
            ->where('hasAdmin', false));
});

it('builds the tenant link on localhost even when the console is opened on a bare IP', function () {
    $admin = $this->superAdmin();
    $this->provision('Acme Manufacturing', 'acme');

    // 127.0.0.1 can't carry a subdomain — the link must fall back to localhost so it resolves.
    $this->actingAsPlatform($admin)
        ->get('http://127.0.0.1/organizations/acme')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('workspaceUrl', 'http://acme.localhost/')
            ->where('loginUrl', 'http://acme.localhost/login'));
});
