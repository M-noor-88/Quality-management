<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validates a staff member editing **their own** name and email on `/settings`.
 *
 * There is no id in the route and none is accepted from the body: the subject is always
 * `Auth::guard('platform')->user()`. An "edit user" form that takes an id is one missing check away
 * from letting a consultant rewrite a super admin's login, and this form has no reason to take one.
 *
 * The email is the sign-in credential, so changing it is gated on re-entering the current password
 * — the standard defence against someone typing on an unlocked, already-signed-in machine. The
 * name is not: it is not a credential, and demanding a password to fix a typo trains people to
 * enter it reflexively.
 */
final class UpdatePlatformProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('platform')->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'string', 'email', 'max:150',
                // Ignoring your own row: otherwise saving the form without touching the email
                // fails the uniqueness check against yourself.
                Rule::unique('platform_users', 'email')->ignore($user->getKey()),
            ],
            'current_password' => [
                Rule::requiredIf(fn (): bool => $this->emailIsChanging($user)),
                'nullable',
                'string',
                // Checked against the `platform` guard, not the default `web` one — a tenant
                // password must never satisfy a Console form.
                'current_password:platform',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your current password to change the address you sign in with.',
            'current_password.current_password' => 'That is not your current password.',
        ];
    }

    /** Compared case-insensitively: `platform_users.email` is `citext`, so casing is not a change. */
    public function emailIsChanging(PlatformUser $user): bool
    {
        return mb_strtolower(trim($this->string('email')->value())) !== mb_strtolower($user->email);
    }
}
