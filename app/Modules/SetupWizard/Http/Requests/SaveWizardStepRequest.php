<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Http\Requests;

use App\Modules\Structure\Models\ManagementSystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validates a wizard step change. Admin-only (the wizard is the org-admin onboarding flow);
 * reuses the structure gate since the wizard drives the structure modules.
 */
final class SaveWizardStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', ManagementSystem::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'step' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }
}
