<?php

declare(strict_types=1);

namespace App\Modules\Structure\Providers;

use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;
use App\Modules\Structure\Policies\StructurePolicy;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * Structure module (tenant context): management systems (IMS), processes, activities and
 * reordering. Structure editing is admin-only — one StructurePolicy guards all three models
 * (registered here; HTTP routes live in routes/tenant.php so they get the tenancy stack).
 */
class StructureServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(ManagementSystem::class, StructurePolicy::class);
        Gate::policy(Process::class, StructurePolicy::class);
        Gate::policy(Activity::class, StructurePolicy::class);
    }
}
