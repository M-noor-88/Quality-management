<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validates the "Create consultant" form on the Platform Console — super-admin only. The email must
 * be unique across all platform users (consultants share the `platform_users` table with admins).
 */
final class CreateConsultantRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('platform_users', 'email')],
        ];
    }
}
