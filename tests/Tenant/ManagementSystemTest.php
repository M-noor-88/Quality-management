<?php

declare(strict_types=1);

use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Models\ManagementSystem;

/*
| Management systems (IMS — D8): admin CRUD + archive lifecycle + unique standard code +
| admin-only enforcement.
*/

it('lets an admin create a management system over HTTP', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/management-systems', [
            'name' => 'ISO 9001 — Quality',
            'standard_code' => 'ISO 9001:2015',
        ])
        ->assertRedirect();

    expect($this->tenant->run(
        fn () => ManagementSystem::query()->where('standard_code', 'ISO 9001:2015')->exists()
    ))->toBeTrue();
});

it('rejects a duplicate standard code', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => app(CreateManagementSystemAction::class)->execute([
        'name' => 'Quality', 'standard_code' => 'ISO 9001:2015',
    ]));

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/management-systems', [
            'name' => 'Duplicate', 'standard_code' => 'ISO 9001:2015',
        ])
        ->assertSessionHasErrors('standard_code');
});

it('archives then reactivates a management system', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $id = $this->tenant->run(
        fn () => app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'X'])->id
    );

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/management-systems/{$id}/archive")
        ->assertRedirect();
    expect($this->tenant->run(fn () => ManagementSystem::query()->find($id)->status->value))->toBe('archived');

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/management-systems/{$id}/activate")
        ->assertRedirect();
    expect($this->tenant->run(fn () => ManagementSystem::query()->find($id)->status->value))->toBe('active');
});

it('forbids a non-admin from creating a management system', function () {
    $manager = $this->makeUser('manager', email: 'manager@acme.test');

    $this->actingAsTenant($manager)
        ->post('http://acme.localhost/structure/management-systems', [
            'name' => 'X', 'standard_code' => 'Y',
        ])
        ->assertForbidden();
});
