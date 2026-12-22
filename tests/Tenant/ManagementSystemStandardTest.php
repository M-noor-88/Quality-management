<?php

declare(strict_types=1);

use App\Modules\Structure\Models\ManagementSystem;

/*
| Sprint 17 (follow-up) — a tenant's management system picks its standard from the central catalog
| (seeded), not free text. This is what keeps the portfolio "by standard" view free of typos.
*/

it('lets an admin pick a catalog standard for a management system', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/management-systems', [
            'name' => 'Quality',
            'standard_code' => 'ISO 9001:2015',   // a seeded catalog standard
        ])
        ->assertRedirect();

    expect($this->tenant->run(
        fn () => ManagementSystem::query()->where('standard_code', 'ISO 9001:2015')->exists()
    ))->toBeTrue();
});

it('rejects an off-catalog (free-text) standard for a management system', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/management-systems', [
            'name' => 'Quality',
            'standard_code' => 'IOS-9001:2015',   // the classic typo — not in the catalog
        ])
        ->assertSessionHasErrors('standard_code');

    expect($this->tenant->run(fn () => ManagementSystem::query()->count()))->toBe(0);
});
