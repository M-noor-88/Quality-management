<?php

declare(strict_types=1);

use App\Modules\Tenancy\Enums\TenantStatus;

/*
| Subdomain routing + middleware rejection. Central domains serve the central app;
| tenant subdomains serve the tenant app; unknown/suspended tenants are rejected.
*/

it('serves the central app on the central domain', function () {
    // Central root shows the public QMS landing to guests.
    $this->get('http://localhost/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Welcome'));
    $this->get('http://localhost/login')->assertOk();
    $this->get('http://localhost/_styleguide')->assertOk();
    $this->get('http://localhost/health')->assertOk();
});

it('serves a provisioned tenant on its subdomain', function () {
    $this->provision('Acme Manufacturing', 'acme');

    // Guests on a tenant subdomain see that org's branded welcome.
    $this->get('http://acme.localhost/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Tenant/Welcome'));

    $this->get('http://acme.localhost/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Auth/Login'));
});

it('returns 404 for an unknown tenant subdomain', function () {
    $this->get('http://nope.localhost/')->assertNotFound();
});

it('rejects a suspended tenant with 403', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    $tenant->update(['status' => TenantStatus::Suspended]);

    $this->get('http://acme.localhost/')->assertForbidden();
});
