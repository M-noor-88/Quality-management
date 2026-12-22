<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Tenant authentication on the `web` guard. Runs inside the tenant context (the subdomain
 * middleware initializes tenancy first), so the credential lookup hits the tenant schema.
 * Fully isolated from the central `platform` guard.
 */
final class TenantAuthController
{
    public function showLogin(): RedirectResponse|InertiaResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect('/dashboard');
        }

        return Inertia::render('Auth/Login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => $request->string('email')->value(),
            'password' => $request->string('password')->value(),
            'status' => UserStatus::Active->value,
        ];

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        return redirect('/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
