<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validates the "Edit consultant" form on the Platform Console — super-admin only, and the same
 * rules as creation except the uniqueness check ignores the consultant being edited (otherwise
 * saving the form without touching the email would fail against their own row).
 *
 * Only name and email are editable here. Role is fixed (a consultant never becomes a super admin
 * by way of an edit form), `is_active` has its own audited toggle, and the password is only ever
 * set by the one-time generator.
 */
final class UpdateConsultantRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var PlatformUser|null $user */
        $user = Auth::guard('platform')->user();

        return $user?->isSuperAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var PlatformUser $consultant */
        $consultant = $this->route('consultant');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('platform_users', 'email')->ignore($consultant->getKey()),
            ],
        ];
    }
}
