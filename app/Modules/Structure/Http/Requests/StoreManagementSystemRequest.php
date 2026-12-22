<?php

declare(strict_types=1);

namespace App\Modules\Structure\Http\Requests;

use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Tenancy\Models\Standard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates creating a management system (admin-only — Wizard Step 1a). The standard is chosen from
 * the central catalog (the UI offers a dropdown) — a free-text value is rejected, so the portfolio
 * "by standard" view never sees typos again.
 */
final class StoreManagementSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', ManagementSystem::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'standard_code' => [
                'required', 'string', 'max:50',
                Rule::in(Standard::activeNames()),
                'unique:management_systems,standard_code',
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
