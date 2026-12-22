<?php

declare(strict_types=1);

use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Models\Dashboard;
use App\Modules\Structure\Actions\CreateManagementSystemAction;

/*
| Per-scope dashboard resolution (Sprint 10, D3): a dashboard is found-or-created for each scope
| (company / management_system / …), named after its entity, and resolution is idempotent. Invalid
| scope types or missing entities 404. Viewing is open to view_dashboard; only admin/manager edit.
*/

it('renders and creates the company dashboard', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboards')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboards/Show')
            ->where('dashboard.scopeType', 'company')
            ->where('dashboard.name', 'Company')
            ->where('canEdit', true));

    expect($this->tenant->run(fn (): int => Dashboard::query()
        ->where('scope_type', ScopeType::Company)->count()))->toBe(1);
});

it('resolves the company dashboard only once', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)->get('http://acme.localhost/dashboards')->assertOk();
    $this->actingAsTenant($admin)->get('http://acme.localhost/dashboards')->assertOk();

    expect($this->tenant->run(fn (): int => Dashboard::query()->count()))->toBe(1);
});

it('renders a management-system dashboard named after the entity', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $msId = $this->tenant->run(fn (): int => app(CreateManagementSystemAction::class)
        ->execute(['name' => 'ISO 9001 — Quality', 'standard_code' => 'ISO 9001'])->id);

    $this->actingAsTenant($admin)
        ->get("http://acme.localhost/dashboards/management_system/{$msId}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboards/Show')
            ->where('dashboard.scopeType', 'management_system')
            ->where('dashboard.scopeId', $msId)
            ->where('dashboard.name', 'ISO 9001 — Quality'));

    expect($this->tenant->run(fn (): int => Dashboard::query()
        ->where('scope_type', ScopeType::ManagementSystem)->where('scope_id', $msId)->count()))->toBe(1);
});

it('404s an unknown scope type', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboards/bogus/1')
        ->assertNotFound();
});

it('404s a missing scope entity', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboards/management_system/999999')
        ->assertNotFound();
});

it('lets a viewer open a dashboard read-only', function () {
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->get('http://acme.localhost/dashboards')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboards/Show')->where('canEdit', false));
});
