<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Validates a staff member changing **their own** Console password.
 *
 * `current_password:platform` names the guard explicitly. The default rule checks the `web` guard,
 * which on the central domain is the *tenant* guard and is not authenticated at all — the check
 * would fail for everyone, and the fix a hurried reader reaches for is to drop the rule.
 *
 * `different:current_password` is not decoration: the whole point of the page is that consultants
 * are still on a password their manager generated and read, and re-submitting the same one would
 * otherwise be recorded in the audit trail as a change.
 */
final class UpdatePlatformPasswordRequest extends FormRequest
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
        return [
            'current_password' => ['required', 'string', 'current_password:platform'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'That is not your current password.',
            'password.different' => 'Choose a password you have not been using — reusing the current one changes nothing.',
        ];
    }
}
