<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Services;

use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Forms\Models\Field;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\SetupWizard\Actions\SaveWizardStepAction;
use App\Modules\SetupWizard\Models\Settings;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;

/**
 * Orchestrates the Setup Wizard over the standalone step modules (Structure/Forms/Formula/
 * Analytics/Access). It does NOT generate the system atomically (D5): each step persists through
 * its own module endpoint as the admin works, and this service only tracks progress (resume),
 * rolls up the review counts, and runs the warnings-only validation. The step modules never
 * depend on the wizard — the dependency points one way (orchestrator → modules).
 */
final class SetupWizardService
{
    public function __construct(
        private readonly ValidationEngine $validation,
        private readonly SaveWizardStepAction $stepAction,
    ) {}

    /** Incremental save (D5): persist the active step so the admin can resume where they left off. */
    public function saveStep(int $step): Settings
    {
        return $this->stepAction->execute($step);
    }

    /** The step to resume on. */
    public function currentStep(): int
    {
        return Settings::singleton()->setup_current_step;
    }

    /**
     * Counts of everything built so far — the Review-step summary.
     *
     * @return array<string, int>
     */
    public function summary(): array
    {
        return [
            'managementSystems' => ManagementSystem::query()->count(),
            'departments' => Department::query()->count(),
            'processes' => Process::query()->count(),
            'activities' => Activity::query()->count(),
            'fields' => Field::query()->count(),
            'calculatedFields' => CalculatedField::query()->count(),
            'widgets' => Widget::query()->count(),
            'users' => User::query()->count(),
        ];
    }

    /**
     * The Review-step validation results — advisory warnings, never a gate (R9/D5).
     *
     * @return list<array{code: string, message: string, scope: string|null}>
     */
    public function warnings(): array
    {
        return array_map(
            static fn ($warning) => $warning->toArray(),
            $this->validation->validate(),
        );
    }
}
