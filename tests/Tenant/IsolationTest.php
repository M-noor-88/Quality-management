<?php

declare(strict_types=1);

use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Models\PlatformUser;

/*
| Guard isolation + cross-tenant data isolation (AC-5, R-1).
*/

it('keeps the tenant web guard isolated from the platform guard', function () {
    $user = $this->makeUser('admin');

    $this->actingAsTenant($user);

    expect(auth('web')->check())->toBeTrue();
    expect(auth('platform')->check())->toBeFalse();
});

it('does not authenticate a platform admin on the tenant web guard', function () {
    $platformAdmin = PlatformUser::query()->create([
        'name' => 'Super',
        'email' => 'super@qms.test',
        'password' => 'password',
        'role' => PlatformRole::SuperAdmin,
        'is_active' => true,
    ]);

    $this->actingAs($platformAdmin, 'platform');

    expect(auth('platform')->check())->toBeTrue();
    expect(auth('web')->check())->toBeFalse();
});

it('isolates tenant users by schema — AC-5', function () {
    $this->makeUser('admin', email: 'admin@acme.test');

    $globex = $this->provision('Globex Corporation', 'globex');

    // Acme's user does not exist in Globex's schema.
    $countInGlobex = $globex->run(fn () => User::query()->where('email', 'admin@acme.test')->count());
    expect($countInGlobex)->toBe(0);

    // And Acme credentials cannot log into Globex.
    tenancy()->end();
    $this->post('http://globex.localhost/login', [
        'email' => 'admin@acme.test',
        'password' => 'password',
    ])->assertSessionHasErrors('email');
});

it('only seeds active users with the active status', function () {
    $user = $this->makeUser('viewer');

    expect($user->status)->toBe(UserStatus::Active);
});
