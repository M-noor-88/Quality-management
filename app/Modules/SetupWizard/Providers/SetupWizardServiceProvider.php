<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Providers;

use App\Shared\Providers\ModuleServiceProvider;

/**
 * SetupWizard module (tenant context): orchestrates the 6 setup steps with
 * incremental save (D5) across Structure/Forms/Access/Analytics. Wired in Sprint 13+.
 */
class SetupWizardServiceProvider extends ModuleServiceProvider {}
