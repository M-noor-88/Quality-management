<?php

declare(strict_types=1);

use App\Modules\Access\Models\User;
use Illuminate\Support\Facades\DB;

/*
| Tenant authentication on the web guard, served under the tenant subdomain.
*/

it('shows the login page to guests on the tenant subdomain', function () {
    $this->get('http://acme.localhost/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Auth/Login'));
});

it('shows the org welcome at the tenant root for guests', function () {
    $this->get('http://acme.localhost/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Tenant/Welcome'));
});

it('redirects protected routes to login for guests', function () {
    $this->get('http://acme.localhost/dashboard')->assertRedirect('/login');
    $this->get('http://acme.localhost/settings/users')->assertRedirect('/login');
});

it('lets an active user sign in', function () {
    $this->makeUser('admin', email: 'admin@acme.test', password: 'secret-pass-1');

    $this->post('http://acme.localhost/login', [
        'email' => 'admin@acme.test',
        'password' => 'secret-pass-1',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated('web');
});

it('rejects bad credentials', function () {
    $this->makeUser('admin', email: 'admin@acme.test', password: 'secret-pass-1');

    $this->post('http://acme.localhost/login', [
        'email' => 'admin@acme.test',
        'password' => 'wrong',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('web');
});

it('blocks a suspended user from signing in', function () {
    $this->makeUser('admin', email: 'admin@acme.test', password: 'secret-pass-1');
    $this->tenant->run(fn () => DB::table('users')->where('email', 'admin@acme.test')->update(['status' => 'suspended']));

    $this->post('http://acme.localhost/login', [
        'email' => 'admin@acme.test',
        'password' => 'secret-pass-1',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('web');
});

it('logs a user out', function () {
    $user = $this->makeUser('admin');

    $this->actingAsTenant($user)
        ->post('http://acme.localhost/logout')
        ->assertRedirect('/login');

    $this->assertGuest('web');
});

it('redirects an authenticated user from the root to the dashboard', function () {
    $user = $this->makeUser('admin');

    $this->actingAsTenant($user)
        ->get('http://acme.localhost/')
        ->assertRedirect('/dashboard');

    // Sanity: the user is a real persisted tenant record.
    expect($this->tenant->run(fn () => User::query()->count()))->toBe(1);
});
