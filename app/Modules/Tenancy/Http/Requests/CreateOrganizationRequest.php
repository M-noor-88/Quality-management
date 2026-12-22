<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Standard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validates the org onboarding form. The slug becomes the tenant's subdomain and its
 * PostgreSQL schema name (`tenant_<slug>`), so it must be a clean DNS/identifier label,
 * unique, and not collide with a reserved central label.
 */
final class CreateOrganizationRequest extends FormRequest
{
    /** Labels that must never become a tenant subdomain. */
    private const RESERVED = ['admin', 'www', 'app', 'api', 'central', 'mail', 'qms'];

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
            'name' => ['required', 'string', 'max:200'],
            'slug' => [
                'required', 'string', 'min:2', 'max:63',
                // lowercase letters/digits, single hyphens between, schema-safe.
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED),
                Rule::unique('pgsql.tenants', 'slug'),
            ],
            // Chosen from the central catalog (the UI offers a dropdown); a crafted off-catalog value
            // is rejected so the portfolio "by standard" view stays clean.
            'primary_standard' => ['nullable', 'string', Rule::in(Standard::activeNames())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'The subdomain may only contain lowercase letters, numbers and single hyphens.',
        ];
    }
}
