<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\OrganizationLogo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Validates an organization logo upload — super-admin only.
 *
 * `image` is deliberately **not** used on its own. Laravel's `image` rule accepts SVG, and an SVG
 * is a script container: served same-origin it can carry `<script>` and run against the Console's
 * session. So the type list is explicit, and SVG is excluded — every other format here is inert.
 *
 * `dimensions` caps the pixel count as well as the byte count. A 2 MB PNG can still decode to a
 * 20000×20000 bitmap, and anything that later resizes it would allocate gigabytes doing so.
 */
final class UpdateOrganizationLogoRequest extends FormRequest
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
            'logo' => [
                'required',
                'file',
                'mimes:png,jpg,jpeg,webp',
                'max:'.OrganizationLogo::MAX_KILOBYTES,
                'dimensions:max_width=4000,max_height=4000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.mimes' => 'Use a PNG, JPEG or WebP file. SVG is not accepted — it can carry script.',
            'logo.max' => 'The logo must be 2 MB or smaller.',
            'logo.dimensions' => 'The image is too large — 4000 × 4000 pixels is the maximum.',
        ];
    }
}
