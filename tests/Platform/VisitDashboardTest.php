<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/*
| Every platform-staff visit to a client dashboard must be audited (R3.1).
*/

it('audits a platform admin visiting a tenant dashboard', function () {
    $admin = $this->superAdmin();
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($admin)
        ->get('http://localhost/organizations/acme/visit')
        ->assertRedirect('http://acme.localhost/');

    expect(
        DB::table('platform_audit_logs')
            ->where('action', 'visited_dashboard')
            ->where('tenant_id', $tenant->id)
            ->where('platform_user_id', $admin->id)
            ->exists()
    )->toBeTrue();
});

it('forbids a consultant visiting an unassigned organization', function () {
    $consultant = $this->consultant();
    $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($consultant)
        ->get('http://localhost/organizations/acme/visit')
        ->assertForbidden();
});
