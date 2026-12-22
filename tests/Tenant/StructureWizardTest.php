<?php

declare(strict_types=1);

use App\Modules\SetupWizard\Models\Settings;

/*
| The Setup Wizard shell + the standalone Structure page: admin-only access, and
| setup_current_step persistence (resume).
*/

it('renders the wizard for an admin', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/setup')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Setup/Wizard'));
});

it('renders the standalone structure page for an admin', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/settings/structure')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Settings/Structure/Index'));
});

it('persists the current wizard step', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/setup/step', ['step' => 2])
        ->assertRedirect();

    expect($this->tenant->run(fn () => Settings::singleton()->setup_current_step))->toBe(2);
});

it('forbids non-admins from the wizard and the structure page', function () {
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');

    $this->actingAsTenant($viewer)->get('http://acme.localhost/setup')->assertForbidden();
    $this->actingAsTenant($viewer)->get('http://acme.localhost/settings/structure')->assertForbidden();
});
