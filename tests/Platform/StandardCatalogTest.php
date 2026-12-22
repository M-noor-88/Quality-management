<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\Standard;

/*
| Sprint 17 (follow-up) — the central standards catalog the super admin maintains. Onboarding and
| tenant setup pick from it (no more free-text typos like "IOS-9001:2015"). Super-admin only.
*/

it('lets a super admin add a standard', function () {
    $admin = $this->superAdmin();

    $this->actingAsPlatform($admin)
        ->post('http://localhost/standards', ['name' => 'ISO 99001:2099'])
        ->assertRedirect();

    expect(Standard::query()->where('name', 'ISO 99001:2099')->where('is_active', true)->exists())->toBeTrue();
});

it('forbids a consultant from managing standards', function () {
    $consultant = $this->consultant();

    $this->actingAsPlatform($consultant)->get('http://localhost/standards')->assertForbidden();
    $this->actingAsPlatform($consultant)->post('http://localhost/standards', ['name' => 'X'])->assertForbidden();
});

it('rejects a duplicate standard name', function () {
    $admin = $this->superAdmin();
    Standard::query()->create(['name' => 'ISO 12345:2020', 'is_active' => true, 'sort_order' => 99]);

    $this->actingAsPlatform($admin)
        ->post('http://localhost/standards', ['name' => 'ISO 12345:2020'])
        ->assertSessionHasErrors('name');
});

it('renames a standard', function () {
    $admin = $this->superAdmin();
    $standard = Standard::query()->create(['name' => 'ISO old:2000', 'is_active' => true, 'sort_order' => 99]);

    $this->actingAsPlatform($admin)
        ->put("http://localhost/standards/{$standard->id}", ['name' => 'ISO new:2024'])
        ->assertRedirect();

    expect($standard->fresh()->name)->toBe('ISO new:2024');
});

it('deactivates a standard so it drops out of the active names', function () {
    $admin = $this->superAdmin();
    $standard = Standard::query()->create(['name' => 'ISO toggle:2020', 'is_active' => true, 'sort_order' => 99]);

    $this->actingAsPlatform($admin)
        ->patch("http://localhost/standards/{$standard->id}/active", ['active' => false])
        ->assertRedirect();

    expect($standard->fresh()->is_active)->toBeFalse();
    expect(Standard::activeNames())->not->toContain('ISO toggle:2020');

    $this->actingAsPlatform($admin)
        ->patch("http://localhost/standards/{$standard->id}/active", ['active' => true])
        ->assertRedirect();

    expect(Standard::activeNames())->toContain('ISO toggle:2020');
});

it('rejects an off-catalog primary standard at onboarding', function () {
    $admin = $this->superAdmin();

    $this->actingAsPlatform($admin)
        ->post('http://localhost/organizations', [
            'name' => 'Acme',
            'slug' => 'acme',
            'primary_standard' => 'Made Up 123',
        ])
        ->assertSessionHasErrors('primary_standard');
});
