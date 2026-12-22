<?php

declare(strict_types=1);

namespace App\Modules\Findings\Providers;

use App\Modules\Findings\Models\Finding;
use App\Modules\Findings\Policies\FindingPolicy;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * Findings module (tenant context): findings + corrective actions, the single-approver close (D4),
 * SLA due dates, and evidence-to-close (R17). Authorization is permission × department via
 * FindingPolicy. HTTP routes live in routes/tenant.php so they get the tenancy stack.
 */
class FindingsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(Finding::class, FindingPolicy::class);
    }
}
