<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a public "Contact us" submission. Open to guests (the marketing site is unauthenticated),
 * but rate-limited at the route and protected by a honeypot: `website` is a hidden field a human never
 * fills, so any value flags a bot — `prohibited` rejects it without leaking why.
 */
final class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            // Honeypot — must be empty/absent. Bots that fill every field trip this.
            'website' => ['prohibited'],
        ];
    }
}
