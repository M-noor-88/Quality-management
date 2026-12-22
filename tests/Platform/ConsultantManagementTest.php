<?php

declare(strict_types=1);

use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Models\PlatformUser;

/*
| Sprint 17 (follow-up) — the super admin creates and manages the firm's consultants from the Console.
| Create issues a one-time temp password; deactivating flips is_active (login already filters on it),
| keeping the account + authored work. All super-admin only (Anchor §5.2).
*/

it('lets a super admin create a consultant with a one-time temp password', function () {
    $superAdmin = $this->superAdmin();

    $this->actingAsPlatform($superAdmin)
        ->post('http://localhost/consultants', ['name' => 'Sarah Consultant', 'email' => 'sarah@qms.test'])
        ->assertRedirect()
        ->assertSessionHas('temporaryPassword');

    $consultant = PlatformUser::query()->where('email', 'sarah@qms.test')->first();
    expect($consultant)->not->toBeNull();
    expect($consultant->role)->toBe(PlatformRole::Consultant);
    expect($consultant->is_active)->toBeTrue();
});

it('forbids a consultant from creating consultants', function () {
    $consultant = $this->consultant();

    $this->actingAsPlatform($consultant)
        ->post('http://localhost/consultants', ['name' => 'X', 'email' => 'x@qms.test'])
        ->assertForbidden();

    expect(PlatformUser::query()->where('email', 'x@qms.test')->exists())->toBeFalse();
});

it('rejects a duplicate email', function () {
    $superAdmin = $this->superAdmin();
    $this->consultant(['email' => 'taken@qms.test']);

    $this->actingAsPlatform($superAdmin)
        ->post('http://localhost/consultants', ['name' => 'Dup', 'email' => 'taken@qms.test'])
        ->assertSessionHasErrors('email');
});

it('deactivates and reactivates a consultant', function () {
    $superAdmin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test']);

    $this->actingAsPlatform($superAdmin)
        ->patch("http://localhost/consultants/{$consultant->id}/active", ['active' => false])
        ->assertRedirect();
    expect($consultant->fresh()->is_active)->toBeFalse();

    $this->actingAsPlatform($superAdmin)
        ->patch("http://localhost/consultants/{$consultant->id}/active", ['active' => true])
        ->assertRedirect();
    expect($consultant->fresh()->is_active)->toBeTrue();
});

it('blocks a deactivated consultant from signing in', function () {
    $superAdmin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test']);     // password: 'password'

    $this->actingAsPlatform($superAdmin)
        ->patch("http://localhost/consultants/{$consultant->id}/active", ['active' => false]);

    // The deactivated consultant cannot authenticate — login filters credentials on is_active, so
    // the attempt is rejected with an error (the proof that deactivation blocks sign-in).
    $this->post('http://localhost/login', ['email' => 'sarah@qms.test', 'password' => 'password'])
        ->assertSessionHasErrors('email');
});

it('does not toggle a non-consultant platform user', function () {
    $superAdmin = $this->superAdmin();
    $another = $this->superAdmin(['email' => 'super2@qms.test']);

    $this->actingAsPlatform($superAdmin)
        ->patch("http://localhost/consultants/{$another->id}/active", ['active' => false])
        ->assertNotFound();

    expect($another->fresh()->is_active)->toBeTrue();
});

/*
| The consultant profile + edit pages. `show` reports the consultant's assigned clients and their
| rollups from central tables only — no tenant schema is entered, so the page cost does not grow
| with the number of clients.
*/

it('shows a consultant profile with their assigned clients', function () {
    $superAdmin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test']);
    $tenant = $this->provision('Acme', 'acme');
    $consultant->assignedTenants()->attach($tenant->getKey());

    $this->actingAsPlatform($superAdmin)
        ->get("http://localhost/consultants/{$consultant->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Consultants/Show')
            ->where('consultant.name', 'Consultant')
            ->has('clients', 1)
            ->where('clients.0.name', 'Acme')
            ->has('auditLog'));
});

it('forbids a consultant from opening a consultant profile', function () {
    $consultant = $this->consultant();
    $other = $this->consultant(['email' => 'other@qms.test']);

    $this->actingAsPlatform($consultant)
        ->get("http://localhost/consultants/{$other->id}")
        ->assertForbidden();
});

it('404s the profile of a platform user who is not a consultant', function () {
    $superAdmin = $this->superAdmin();
    $another = $this->superAdmin(['email' => 'super2@qms.test']);

    $this->actingAsPlatform($superAdmin)
        ->get("http://localhost/consultants/{$another->id}")
        ->assertNotFound();
});

it('updates a consultant name and email', function () {
    $superAdmin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test']);

    $this->actingAsPlatform($superAdmin)
        ->get("http://localhost/consultants/{$consultant->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Platform/Consultants/Edit'));

    $this->actingAsPlatform($superAdmin)
        ->put("http://localhost/consultants/{$consultant->id}", [
            'name' => 'Sarah Renamed',
            'email' => 'sarah.renamed@qms.test',
        ])
        ->assertRedirect("/consultants/{$consultant->id}");

    $fresh = $consultant->fresh();
    expect($fresh->name)->toBe('Sarah Renamed');
    expect($fresh->email)->toBe('sarah.renamed@qms.test');
    // The role is never editable through this form.
    expect($fresh->role)->toBe(PlatformRole::Consultant);
});

it('lets a consultant keep their own email when only the name changes', function () {
    $superAdmin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test']);

    $this->actingAsPlatform($superAdmin)
        ->put("http://localhost/consultants/{$consultant->id}", [
            'name' => 'Sarah Renamed',
            'email' => 'sarah@qms.test',
        ])
        ->assertSessionHasNoErrors();

    expect($consultant->fresh()->name)->toBe('Sarah Renamed');
});

it('rejects an update to an email another platform user already holds', function () {
    $superAdmin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test']);
    $this->consultant(['email' => 'taken@qms.test']);

    $this->actingAsPlatform($superAdmin)
        ->put("http://localhost/consultants/{$consultant->id}", [
            'name' => 'Sarah',
            'email' => 'taken@qms.test',
        ])
        ->assertSessionHasErrors('email');

    expect($consultant->fresh()->email)->toBe('sarah@qms.test');
});

it('forbids a consultant from editing a consultant', function () {
    $consultant = $this->consultant();
    $other = $this->consultant(['email' => 'other@qms.test']);

    $this->actingAsPlatform($consultant)
        ->get("http://localhost/consultants/{$other->id}/edit")
        ->assertForbidden();

    $this->actingAsPlatform($consultant)
        ->put("http://localhost/consultants/{$other->id}", ['name' => 'Hijacked', 'email' => 'h@qms.test'])
        ->assertForbidden();

    expect($other->fresh()->name)->toBe('Consultant');
});
