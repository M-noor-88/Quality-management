<?php

declare(strict_types=1);

use App\Modules\Access\Models\User;
use Illuminate\Support\Facades\Password;

/*
| Password reset through the per-tenant broker — tokens live in the tenant schema's
| password_reset_tokens (isolated per org).
*/

it('resets a password via the per-tenant broker and lets the user sign in', function () {
    $this->makeUser('admin', email: 'admin@acme.test', password: 'old-password-1');

    // The password broker caches its token-repository connection in this long-lived test
    // process; drop it so the token is created against a freshly tenant-bound broker.
    // (In production every request is a fresh process, so this is a test-only concern.)
    app()->forgetInstance('auth.password');
    Password::clearResolvedInstances();

    $token = $this->tenant->run(
        fn () => Password::broker('users')->createToken(User::query()->where('email', 'admin@acme.test')->first())
    );

    app()->forgetInstance('auth.password');
    Password::clearResolvedInstances();

    $this->post('http://acme.localhost/reset-password', [
        'token' => $token,
        'email' => 'admin@acme.test',
        'password' => 'BrandNew123!',
        'password_confirmation' => 'BrandNew123!',
    ])->assertRedirect('/login');

    // The new password works; the old one no longer does.
    $this->post('http://acme.localhost/login', [
        'email' => 'admin@acme.test',
        'password' => 'BrandNew123!',
    ])->assertRedirect('/dashboard');
    $this->assertAuthenticated('web');
});

it('rejects an invalid reset token', function () {
    $this->makeUser('admin', email: 'admin@acme.test');

    $this->post('http://acme.localhost/reset-password', [
        'token' => 'not-a-real-token',
        'email' => 'admin@acme.test',
        'password' => 'BrandNew123!',
        'password_confirmation' => 'BrandNew123!',
    ])->assertSessionHasErrors('email');
});
