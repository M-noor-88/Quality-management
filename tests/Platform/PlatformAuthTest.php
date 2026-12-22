<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\Standard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/*
| Platform Console authentication, and its isolation from the tenant `web` guard.
*/

it('lets a valid super admin sign in', function () {
    $this->superAdmin();

    $this->post('http://localhost/login', [
        'email' => 'super@qms.test',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    expect(Auth::guard('platform')->check())->toBeTrue();
});

it('rejects bad credentials', function () {
    $this->superAdmin();

    $this->post('http://localhost/login', [
        'email' => 'super@qms.test',
        'password' => 'wrong',
    ])->assertSessionHasErrors('email');

    expect(Auth::guard('platform')->check())->toBeFalse();
});

it('blocks an inactive platform user', function () {
    $this->superAdmin(['is_active' => false]);

    $this->post('http://localhost/login', [
        'email' => 'super@qms.test',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    expect(Auth::guard('platform')->check())->toBeFalse();
});

it('redirects guests away from the console', function () {
    $this->get('http://localhost/dashboard')->assertRedirect('/login');
    $this->get('http://localhost/organizations')->assertRedirect('/login');
});

it('keeps the platform guard isolated from the tenant web guard', function () {
    $admin = $this->superAdmin();

    $this->actingAsPlatform($admin);

    // Authenticated on 'platform', but the tenant 'web' guard sees no one.
    expect(Auth::guard('platform')->check())->toBeTrue();
    expect(Auth::guard('web')->check())->toBeFalse();
    expect(Auth::guard('web')->user())->toBeNull();
});

it('serves the login page to guests on the central domain', function () {
    $this->get('http://localhost/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Platform/Auth/Login'));
});

it('shows what the console manages, from live figures', function () {
    $this->superAdmin();
    $this->consultant(['email' => 'active@qms.test', 'is_active' => true]);
    $this->consultant(['email' => 'retired@qms.test', 'is_active' => false]);

    $this->get('http://localhost/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            // The three figures mirror what the Console manages. Standards are seeded by
            // the migration; organizations start empty in this suite.
            ->where('stats.consultants', 1)   // the inactive one is excluded
            ->where('stats.standards', count(Standard::DEFAULTS))
            ->where('stats.organizations', 0)
        );
});

it('drives the session-window copy from config, not a hardcoded claim', function () {
    config(['session.lifetime' => 45]);

    $this->get('http://localhost/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('sessionLifetime', 45));
});

it('still serves the login page when the cache store is down', function () {
    // Production runs CACHE_STORE=redis on this unauthenticated route; a Redis blip must
    // never be able to lock staff out of the console. Tests use the array store, so this
    // failure mode is invisible unless it is forced.
    Cache::partialMock()
        ->shouldReceive('remember')
        ->andThrow(new RuntimeException('Connection refused'));

    $this->get('http://localhost/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('stats.organizations', 0)
            ->where('stats.standards', 0)
            ->where('stats.consultants', 0)
        );
});
