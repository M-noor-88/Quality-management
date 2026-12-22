<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validates creating or renaming a catalog standard (super-admin only). The name is unique across
 * the catalog; on update the edited row is ignored.
 */
final class StandardRequest extends FormRequest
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
        $standard = $this->route('standard');

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('pgsql.standards', 'name')->ignore($standard),
            ],
        ];
    }
}
