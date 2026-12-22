<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Http\Controllers;

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Http\Requests\StoreUserRequest;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Analytics\Support\WidgetData;
use App\Modules\Forms\Support\FieldData;
use App\Modules\Formula\Support\CalculatedFieldData;
use App\Modules\SetupWizard\Actions\ActivateSystemAction;
use App\Modules\SetupWizard\Actions\SaveWizardStepAction;
use App\Modules\SetupWizard\Http\Requests\SaveWizardStepRequest;
use App\Modules\SetupWizard\Models\Settings;
use App\Modules\SetupWizard\Services\SetupWizardService;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Support\StructureTree;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The Setup Wizard — the org-admin onboarding flow (admin-only via the structure gate, R-4). It
 * orchestrates the standalone step modules (Sprints 3–10): each step renders the same panels the
 * standalone pages use and saves through their own endpoints (D5 — incremental save, no atomic
 * generate). Step 6 rolls up a review summary + warnings and ships "Activate System".
 */
final class WizardController
{
    public function show(SetupWizardService $wizard): InertiaResponse
    {
        Gate::authorize('viewAny', ManagementSystem::class);

        $settings = Settings::singleton();

        return Inertia::render('Setup/Wizard', [
            ...StructureTree::build(),
            'fields' => FieldData::all(),
            'calculatedFields' => CalculatedFieldData::all(),
            'widgets' => WidgetData::forIndex(),
            'sources' => WidgetData::sourceOptions(),
            'roles' => $this->roles(),
            'users' => $this->users(),
            'currentStep' => $settings->setup_current_step,
            'summary' => $wizard->summary(),
            'warnings' => $wizard->warnings(),
            'setupCompleted' => $settings->setup_completed,
            'activatedAt' => $settings->activated_at?->toIso8601String(),
        ]);
    }

    public function saveStep(SaveWizardStepRequest $request, SaveWizardStepAction $action): RedirectResponse
    {
        $action->execute($request->integer('step'));

        return back();
    }

    /**
     * Add a team member from inside the wizard (Step 5). Reuses the Access module's request +
     * action (so the module stays standalone) but returns to the wizard rather than the standalone
     * users page — keeping the guided flow intact.
     */
    public function storeUser(StoreUserRequest $request, CreateUserAction $action): RedirectResponse
    {
        $action->execute(
            $request->string('name')->value(),
            $request->string('email')->value(),
            $request->string('password')->value(),
            $request->integer('role_id'),
            $request->input('department_ids', []),
        );

        return back()->with('success', 'Team member added.');
    }

    /** Step 6 — flip the system live and invite the team (R-9). */
    public function activate(Request $request, ActivateSystemAction $action): RedirectResponse
    {
        Gate::authorize('viewAny', ManagementSystem::class);

        $action->execute($request->user());

        return back()->with('success', 'System activated. Your team has been invited.');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function roles(): Collection
    {
        return Role::query()->orderBy('id')->get()
            ->map(fn (Role $role): array => ['id' => $role->id, 'name' => $role->slug->label()]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function users(): Collection
    {
        return User::query()->with(['role', 'departments:id,name'])->orderBy('name')->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->slug->label(),
                'departments' => $user->departments->pluck('name'),
            ]);
    }
}
