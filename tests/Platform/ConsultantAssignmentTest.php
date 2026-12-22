<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/*
| Sprint 17 — consultant assignment (central `consultant_assignments`). A super admin attaches /
| detaches a consultant from a client org via the Console; both are audited. A consultant cannot
| manage assignments (R2 / Anchor §5.2).
*/

it('lets a super admin assign and unassign a consultant, audited', function () {
    $superAdmin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test']);
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    // Assign.
    $this->actingAsPlatform($superAdmin)
        ->post("http://localhost/organizations/{$tenant->slug}/consultants", ['consultant_id' => $consultant->id])
        ->assertRedirect();

    expect(DB::table('consultant_assignments')
        ->where('platform_user_id', $consultant->id)
        ->where('tenant_id', $tenant->id)
        ->exists())->toBeTrue();

    expect(DB::table('platform_audit_logs')
        ->where('action', 'assigned_consultant')
        ->where('tenant_id', $tenant->id)
        ->where('platform_user_id', $superAdmin->id)
        ->exists())->toBeTrue();

    // Unassign.
    $this->actingAsPlatform($superAdmin)
        ->delete("http://localhost/organizations/{$tenant->slug}/consultants/{$consultant->id}")
        ->assertRedirect();

    expect(DB::table('consultant_assignments')
        ->where('platform_user_id', $consultant->id)
        ->where('tenant_id', $tenant->id)
        ->exists())->toBeFalse();

    expect(DB::table('platform_audit_logs')->where('action', 'unassigned_consultant')->exists())->toBeTrue();
});

it('forbids a consultant from assigning consultants', function () {
    $consultant = $this->consultant();
    $other = $this->consultant(['email' => 'other@qms.test']);
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($consultant)
        ->post("http://localhost/organizations/{$tenant->slug}/consultants", ['consultant_id' => $other->id])
        ->assertForbidden();

    expect(DB::table('consultant_assignments')->count())->toBe(0);
});

it('rejects assigning a non-consultant platform user', function () {
    $superAdmin = $this->superAdmin();
    $another = $this->superAdmin(['email' => 'super2@qms.test']);
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($superAdmin)
        ->post("http://localhost/organizations/{$tenant->slug}/consultants", ['consultant_id' => $another->id])
        ->assertSessionHasErrors('consultant_id');

    expect(DB::table('consultant_assignments')->count())->toBe(0);
});
