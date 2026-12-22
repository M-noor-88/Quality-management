<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validates assigning a consultant to a client org (super-admin only). The chosen user must be an
 * existing platform user with the `consultant` role.
 */
final class AssignConsultantRequest extends FormRequest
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
            'consultant_id' => [
                'required',
                'integer',
                Rule::exists('platform_users', 'id')->where('role', PlatformRole::Consultant->value),
            ],
        ];
    }
}
