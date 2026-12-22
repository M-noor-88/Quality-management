<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Http\Requests\PlatformLoginRequest;
use App\Modules\Tenancy\Support\ConsoleLoginStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Platform Console authentication (the `platform` guard). Fully separate from the tenant
 * `web` guard — different provider, model and session key.
 */
final class PlatformAuthController
{
    public function showLogin(): RedirectResponse|InertiaResponse
    {
        if (Auth::guard('platform')->check()) {
            return redirect('/dashboard');
        }

        return Inertia::render('Platform/Auth/Login', [
            // What the Console manages, stated in real numbers (cached, fail-soft).
            'stats' => ConsoleLoginStats::get(),
            // The session window, so the "keep me signed in" copy can't drift from config.
            'sessionLifetime' => (int) config('session.lifetime'),
        ]);
    }

    public function login(PlatformLoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => $request->string('email')->value(),
            'password' => $request->string('password')->value(),
            'is_active' => true,
        ];

        if (! Auth::guard('platform')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        return redirect('/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('platform')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
