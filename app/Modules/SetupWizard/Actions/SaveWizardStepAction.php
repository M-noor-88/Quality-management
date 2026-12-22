<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Actions;

use App\Modules\SetupWizard\Models\Settings;

/**
 * Persists the wizard's current step on the settings singleton so an admin can resume where
 * they left off (D5 — incremental save, no atomic generate). Full orchestration is Sprint 13.
 */
final class SaveWizardStepAction
{
    public function execute(int $step): Settings
    {
        $settings = Settings::singleton();
        $settings->update(['setup_current_step' => $step]);

        return $settings;
    }
}
