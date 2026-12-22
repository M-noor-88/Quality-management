<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Http\Requests\ForgotPasswordRequest;
use App\Modules\Access\Http\Requests\ResetPasswordRequest;
use App\Modules\Access\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Tenant password reset via the per-tenant broker (`users`) — tokens live in the tenant
 * schema's `password_reset_tokens`, so resets are isolated per org. The reset URL is built
 * by `ResetPassword::createUrlUsing()` in AccessServiceProvider (routes are unnamed).
 */
final class PasswordResetController
{
    public function showForgot(): InertiaResponse
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function sendLink(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::broker('users')->sendResetLink([
            'email' => $request->string('email')->value(),
        ]);

        // Don't reveal whether the email exists.
        return back()->with('success', __($status));
    }

    public function showReset(Request $request): InertiaResponse
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => (string) $request->query('token'),
            'email' => (string) $request->query('email'),
        ]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return redirect('/login')->with('success', 'Your password has been reset.');
    }
}
